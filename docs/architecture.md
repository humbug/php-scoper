## Architecture

1. [System architecture](#system-architecture)
    1. [Main components](#main-components)
    1. [A run of `scope`, step by step](#a-run-of-scope-step-by-step)
1. [Code transformation process](#code-transformation-process)
    1. [Scopers](#scopers)
    1. [Bridges](#bridges)
    1. [Scoping PHP files](#scoping-php-files)
1. [Configuration decision flow](#configuration-decision-flow)
1. [Symbol prefixing decision flow](#symbol-prefixing-decision-flow)
1. [Reflector](#reflector)
    1. [Internal symbols](#internal-symbols)
    1. [Configuration symbol reflector](#configuration-symbol-reflector)
1. [Exposed symbols and the scoper autoload](#exposed-symbols-and-the-scoper-autoload)

This page explains how PHP-Scoper works internally. It is meant for
contributors, and for users who want to understand why a symbol was, or was
not, prefixed. Class names are relative to the `Humbug\PhpScoper` namespace
and live under `src/`.


### System architecture

PHP-Scoper reads a set of files, rewrites them so that the code they declare
lives under a prefixed namespace, and writes the result to an output
directory. For example, `Psr\Log\LoggerInterface` becomes
`Scoped\Psr\Log\LoggerInterface`. Code that the configuration excludes (and
PHP's own classes, functions and constants) is left untouched.

The diagram shows how a run of the main command, `scope`, goes through
the system. It moves through three stages: load the configuration, scope each
file, then write the files and the scoper autoload.

```mermaid
flowchart TB
    user(["User"]) -->|"php-scoper scope"| cliApplication

    subgraph consoleLayer ["Console layer"]
        cliApplication["bin/php-scoper<br/>Console\Application"]
        scopeCommand["ScopeCommand"]
        configurationLoader["ConfigurationLoader"]
        consoleScoper["ConsoleScoper"]
        cliApplication --> scopeCommand
        scopeCommand --> configurationLoader
        scopeCommand --> consoleScoper
    end

    subgraph configurationLayer ["Configuration"]
        configFile[/"scoper.inc.php"/]
        configurationFactory["ConfigurationFactory"]
        configuration["Configuration<br/>prefix, files, patchers,<br/>SymbolsConfiguration"]
        configFile --> configurationFactory --> configuration
    end

    subgraph scopingLayer ["Scoping"]
        scoperFactory["StandardScoperFactory"]
        scoperChain["Scoper chain<br/>PHP, Composer, bridges, patchers"]
        symbolReflector["ConfigurationSymbolReflector<br/>should this symbol be prefixed?"]
        symbolRecorder["SymbolRecorder<br/>exposed symbols seen so far"]
        scoperFactory --> scoperChain
        scoperChain -->|asks| symbolReflector
        scoperChain -->|records| symbolRecorder
    end

    subgraph outputDirectory ["Output directory"]
        scopedFiles[/"Scoped files"/]
        scoperAutoload[/"vendor/scoper-autoload.php"/]
    end

    configLoader --> configurationFactory
    configuration --> consoleScoper
    consoleScoper --> scoperFactory
    consoleScoper -->|"one file at a time"| scoperChain
    scoperChain --> scopedFiles
    symbolRecorder --> autoloadGenerator["ScoperAutoloadGenerator"] --> scoperAutoload
```

#### Main components

| Component | Where | Role |
|---|---|---|
| Console application | `Console\Application`, `Console\Command\*` | The CLI, built on [fidry/console][fidry-console]. Commands: `scope` (the main one), `init`, `inspect` and `inspect-symbol`. |
| Service container | `Container` | Wires the services by hand and creates them lazily. There is no dependency injection framework. |
| Configuration | `Configuration\*` | `ConfigurationFactory` turns `scoper.inc.php` into a `Configuration`: the prefix, the files to scope, the patchers and the `SymbolsConfiguration` (exposed and excluded symbols). |
| Console scoper | `Console\ConsoleScoper` | Runs the scoping: maps each input file to its output path, scopes it, writes it and finally writes the scoper autoload. |
| Scopers | `Scoper\*` | Turn the contents of one file into its scoped contents. See [Scopers](#scopers). |
| PHP-Parser integration | `PhpParser\*` | Parses PHP code, rewrites the syntax tree with node visitors and prints it back. See [Scoping PHP files](#scoping-php-files). |
| Reflector | `Symbol\Reflector\InternalSymbolReflector`, `Symbol\Reflector\SymbolReflector`, `Symbol\Reflector\ConfigurationSymbolReflector` | Decides whether a symbol must be prefixed. See [Reflector](#reflector). |
| Symbol recorder and autoload | `Symbol\SymbolRecorder`, `Autoload\*` | Collect the exposed symbols and generate `scoper-autoload.php`. See [Exposed symbols](#exposed-symbols-and-the-scoper-autoload). |

#### A run of `scope`, step by step

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant ScopeCommand
    participant ConfigurationLoader
    participant ConsoleScoper
    participant ScoperChain as Scoper chain
    participant OutputDirectory as Output directory

    User->>ScopeCommand: php-scoper scope [paths] [options]
    ScopeCommand->>ConfigurationLoader: load the configuration
    ConfigurationLoader-->>ScopeCommand: Configuration
    ScopeCommand->>OutputDirectory: delete the existing output directory (asks first, unless --force)
    ScopeCommand->>ConsoleScoper: scope(configuration, output directory)
    ConsoleScoper->>ConsoleScoper: create the scoper chain and an empty SymbolRecorder
    loop for each file to scope
        ConsoleScoper->>ScoperChain: scope(file path, contents)
        alt scoped successfully
            ScoperChain-->>ConsoleScoper: scoped contents
        else PHP-Parser cannot parse the file
            ScoperChain-->>ConsoleScoper: error, logged as a warning
            Note over ConsoleScoper: keeps the original contents
        else any other error
            Note over ConsoleScoper: stops the run, unless --continue-on-failure
        end
        ConsoleScoper->>OutputDirectory: write the file, keeping its permissions
    end
    ConsoleScoper->>OutputDirectory: copy the excluded files unchanged
    ConsoleScoper->>OutputDirectory: write vendor/scoper-autoload.php
```

If the run fails, `ConsoleScoper` deletes the output directory, so you never
end up with a half-scoped build.


### Code transformation process

Scoping one file is a pipeline: pick the scoper for the file type, transform
the contents, then apply the patchers.

#### Scopers

A `Scoper` takes a file path and its contents, and returns the scoped
contents. Each scoper handles one type of file and passes every other file to
the next scoper in the chain (they are decorators).
`Scoper\Factory\StandardScoperFactory` builds the chain:

```mermaid
flowchart TD
    fileToScope(["File path + contents"]) --> isFrameworkFile{"Is it a file specific to a framework?<br/>Symfony YAML or XML service configuration,<br/>Blade template"}
    isFrameworkFile -->|yes| bridgeScoper["Scoper of the bridge<br/>prefixes the names"]
    isFrameworkFile -->|no| isPhpFile{"Is it a PHP file?<br/>.php extension, an opening PHP tag<br/>or a PHP shebang"}
    isPhpFile -->|yes| phpScoper["PhpScoper<br/>parse, rewrite, print"]
    isPhpFile -->|no| isComposerJson{"Is it a composer.json?"}
    isComposerJson -->|yes| jsonFileScoper["JsonFileScoper<br/>runs the Composer file scopers"]
    isComposerJson -->|no| isInstalledJson{"Is it vendor/composer/<br/>installed.json?"}
    isInstalledJson -->|yes| installedPackagesScoper["InstalledPackagesScoper<br/>runs the Composer file scopers"]
    isInstalledJson -->|no| nullScoper["NullScoper<br/>unchanged"]

    bridgeScoper --> patchScoper
    phpScoper --> patchScoper
    jsonFileScoper --> patchScoper
    installedPackagesScoper --> patchScoper
    nullScoper --> patchScoper

    patchScoper["PatchScoper<br/>runs every patcher on the result"] --> scopedContents(["Scoped contents"])
```

`PatchScoper` wraps the whole chain, so the patchers run on every file, after
the other scopers. The patchers are the ones of the [bridges](#bridges),
followed by the [patchers][patchers] from the configuration. They fix the cases that
PHP-Scoper cannot detect on its own, such as a class name built from a string
at runtime.

#### Bridges

The code specific to a framework lives in `src/Bridge/<Framework>/`. Each
framework has a `Bridge` which declares what it adds:

| Hook                          | Added to                                    |
|-------------------------------|---------------------------------------------|
| `createPatchers()`            | The patchers, before the configured ones    |
| `createScoper()`              | The scoper chain, before the `PhpScoper`    |
| `createComposerFileScopers()` | `JsonFileScoper`, `InstalledPackagesScoper` |

A `ComposerFileScoper` receives a `ComposerFile`: its type, its path and its
decoded contents, which it scopes in place. `AutoloadPrefixer` is the built-in
one, it runs before the ones of the bridges.

`BridgeChain::createWithBuiltInBridges()` lists the bridges. They are internal:
users extend PHP-Scoper with [patchers][patchers].

| Bridge          | Patchers                                                                                                                                                                                                                                                                                                                       | Scoper                          | Composer files                                            |
|-----------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------|-----------------------------------------------------------|
| `SymfonyBridge` | `SymfonyParentTraitPatcher`, `SymfonyPatcher`                                                                                                                                                                                                                                                                                  | `SymfonyScoper` (YAML and XML)  |                                                           |
| `LaravelBridge` | `LaravelConsoleComponentPatcher`, `LaravelDatabaseNamespacePatcher`, `LaravelClassAliasPatcher`, `LaravelRealTimeFacadePatcher`, `LaravelSerializedClosurePatcher`, `LaravelProviderPartitionPatcher`, `LaravelQueuedJobHandlerPatcher`, `LaravelOncePatcher`, `LaravelGeneratedCodePatcher`, `LaravelDynamicComponentPatcher` | `BladeScoper` (Blade templates) | `extra.laravel.providers`, `extra.laravel.aliases` values |

#### Scoping PHP files

`PhpScoper` does three things:

1. **Parse**: [PHP-Parser][php-parser] turns the code into an abstract syntax
   tree (AST), a tree of objects that represents the code: a namespace
   statement, a class, a function call, and so on.
1. **Traverse**: a set of node visitors walks the tree and rewrites the nodes
   that reference a symbol.
1. **Print**: the printer turns the tree back into code. It reuses the
   original tokens, so the code keeps its formatting where nothing changed.

For example, with the prefix `Scoped`:

```php
// Before
namespace Acme;

use Psr\Log\LoggerInterface;

class Logger implements LoggerInterface
{
    public function log($level, $message): void
    {
        echo strlen($message), PHP_EOL;
    }
}

// After
namespace Scoped\Acme;

use Scoped\Psr\Log\LoggerInterface;

class Logger implements LoggerInterface
{
    public function log($level, $message): void
    {
        echo strlen($message), \PHP_EOL;
    }
}
```

The namespace and the `use` statement are prefixed. `strlen()` is a PHP
function, so it is left as is. `PHP_EOL` is made fully qualified, so that PHP
does not look for a `Scoped\Acme\PHP_EOL` constant.

`PhpParser\Traverser\TraverserFactory` registers the node visitors. Their order
matters, as each visitor relies on the work of the previous ones: for
example, names must be resolved before they can be prefixed.

Most of the work is not in rewriting the tree but in deciding _whether_ a
name should be prefixed. The visitors delegate that decision to the
[Reflector](#reflector).


### Configuration decision flow

Before scoping any file, `scope` decides how the run is set up: which
configuration file to read, which prefix to use and where to write the
result. Each setting can come from a command-line option, the configuration
file or a default value. A command-line option always wins over the
configuration file.

```mermaid
flowchart TD
    scopeCommand(["php-scoper scope"]) --> hasNoConfigOption{"--no-config?"}
    hasNoConfigOption -->|yes| noConfigFile["No configuration file"]
    hasNoConfigOption -->|no| hasConfigOption{"--config given?"}
    hasConfigOption -->|yes| useGivenConfigFile["Use that file"]
    hasConfigOption -->|no| defaultConfigFileExists{"scoper.inc.php exists<br/>in the working directory?"}
    defaultConfigFileExists -->|yes| useDefaultConfigFile["Use scoper.inc.php"]
    defaultConfigFileExists -->|no| runInitCommand["Run the init command,<br/>which offers to create one"] --> noConfigFile

    noConfigFile --> configurationFactory
    useGivenConfigFile --> configurationFactory
    useDefaultConfigFile --> configurationFactory
    configurationFactory["ConfigurationFactory<br/>validates the keys, adds the built-in patchers,<br/>reads the files from the finders and the path arguments"]

    configurationFactory --> hasPrefixOption{"--prefix given?"}
    hasPrefixOption -->|yes| usePrefixOption["Use --prefix"]
    hasPrefixOption -->|no| hasConfiguredPrefix{"prefix in the file?"}
    hasConfiguredPrefix -->|yes| useConfiguredPrefix["Use the configured prefix"]
    hasConfiguredPrefix -->|no| generateRandomPrefix["Generate a random prefix<br/>_PhpScoper + 12 hex characters"]

    usePrefixOption --> hasOutputDirOption
    useConfiguredPrefix --> hasOutputDirOption
    generateRandomPrefix --> hasOutputDirOption
    hasOutputDirOption{"--output-dir given?"}
    hasOutputDirOption -->|yes| useOutputDirOption["Use --output-dir"]
    hasOutputDirOption -->|no| hasConfiguredOutputDir{"output-dir in the file?"}
    hasConfiguredOutputDir -->|yes| useConfiguredOutputDir["Use the configured output-dir"]
    hasConfiguredOutputDir -->|no| useDefaultOutputDir["Use build/"]

    useOutputDirOption --> configurationReady(["Configuration ready"])
    useConfiguredOutputDir --> configurationReady
    useDefaultOutputDir --> configurationReady
```

The files to scope are the union of the configured `finders` and the paths
passed as arguments. The files listed in `exclude-files` are copied to the
output directory unchanged.

The symbol settings (`exclude-*`, `expose-*` and `expose-global-*`) end up in
the `SymbolsConfiguration`, which drives the
[symbol prefixing decision flow](#symbol-prefixing-decision-flow). The
[configuration reference][configuration] describes each key.


### Symbol prefixing decision flow

Every time a node visitor meets a class, function or constant, it asks the
[`ConfigurationSymbolReflector`](#configuration-symbol-reflector) what to do with it. The answer is one of three outcomes:

- **Prefix**: the symbol is renamed, for example `Acme\Foo` becomes
  `Scoped\Acme\Foo`.
- **Leave untouched**: the symbol keeps its original name. This applies to
  PHP's own symbols and to the excluded ones.
- **Prefix and expose**: the symbol is prefixed, but an alias keeps it
  reachable under its original name. See
  [Exposed symbols](#exposed-symbols-and-the-scoper-autoload).

For classes and functions, the decision follows these rules, in this order:

```mermaid
flowchart TD
    symbol(["Class or function<br/>e.g. Acme\Foo"]) --> isInExcludedNamespace{"In an excluded namespace?<br/>exclude-namespaces"}
    isInExcludedNamespace -->|yes| leaveUntouched["Leave untouched"]
    isInExcludedNamespace -->|no| isInternalOrExcluded{"Internal or excluded symbol?<br/>PHP and extensions, or<br/>exclude-classes / exclude-functions"}
    isInternalOrExcluded -->|yes| leaveUntouched
    isInternalOrExcluded -->|no| isExposedGlobalSymbol{"In the global namespace and<br/>expose-global-classes /<br/>expose-global-functions on?"}
    isExposedGlobalSymbol -->|yes| prefixAndExpose["Prefix and expose"]
    isExposedGlobalSymbol -->|no| isListedAsExposed{"Listed in<br/>expose-classes / expose-functions?"}
    isListedAsExposed -->|yes| prefixAndExpose
    isListedAsExposed -->|no| isInExposedNamespace{"In an exposed namespace?<br/>expose-namespaces"}
    isInExposedNamespace -->|yes| prefixAndExpose
    isInExposedNamespace -->|no| prefixSymbol["Prefix"]
```

Exclusion always wins over exposure: a class that is both excluded and
exposed is left untouched.

Constants follow the same rules with one difference. PHP has no way to alias
a constant, so an exposed constant cannot be prefixed and aliased like a
class. Instead, it is **kept under its original name**: its `const` statement
is replaced by a `define()` call with the original fully qualified name. For
the same reason, internal constants and the ones listed in `exclude-constants`
are treated as exposed constants.

The rules above live in `Symbol\Reflector\ConfigurationSymbolReflector`. The node visitors add
context on top of them. For example, `NameStmtPrefixer` does not prefix a name
that is already prefixed, or that a `use` statement already covers.


### Reflector

#### Internal symbols

`Symbol\Reflector\InternalSymbolReflector` identifies _internal_ symbols, i.e. the classes, functions
and constants provided by PHP itself or by a PHP extension. Internal symbols
are never prefixed, as prefixing `strlen()` or `\Exception` would break the
code.

This list cannot be derived from the PHP runtime running PHP-Scoper, as it
depends on the PHP version and the installed extensions. Instead, it is built
from [JetBrains/phpstorm-stubs][phpstorm-stubs] (`PhpStormStubsMap`), which
covers all PHP versions and the most common extensions.

As the stubs are not always complete or up to date, missing symbols are
declared manually in `InternalSymbolReflector` (`MISSING_CLASSES`, `MISSING_FUNCTIONS` and
`MISSING_CONSTANTS`). This is notably required when a new PHP version
introduces new symbols. Additions should be covered in
`tests/Symbol/Reflector/PhpStormStubsReflectorTest.php`.

Users can extend the list of internal symbols with the
[excluded symbols][excluded-symbols] configuration:
`Symbol\Reflector\ConfigurationSymbolReflectorFactory` adds them to the `InternalSymbolReflector`.

As PHP-Scoper scopes itself, the phpstorm-stubs package also requires special
handling when building the PHAR: the stub files must not be scoped, whereas the
namespace of the stubs map must be. The scripts in `res/`, used in
`scoper.inc.php`, take care of this.

#### Configuration symbol reflector

`Symbol\Reflector\ConfigurationSymbolReflector` combines the `InternalSymbolReflector` with the user's
`SymbolsConfiguration` to answer the questions the node visitors ask, for
example "should this class be prefixed?" or "is this function exposed?". It
takes into account:

- the excluded and exposed namespaces (exclusion takes priority);
- the internal symbols;
- the exposed symbols;
- whether the symbols of the global namespace should be exposed.

The [symbol prefixing decision flow](#symbol-prefixing-decision-flow) shows
how they combine.


### Exposed symbols and the scoper autoload

An [exposed symbol][exposed-symbols] is prefixed like any other symbol, but
must remain accessible under its original name.

```mermaid
flowchart LR
    filesBeingScoped(["Files being scoped"]) --> identifierRecorders["Identifier recorders<br/>ClassIdentifierRecorder,<br/>FunctionIdentifierRecorder"]
    identifierRecorders -->|"register exposed<br/>classes and functions"| symbolRecorder["SymbolRecorder"]
    symbolRecorder -->|"once all files<br/>are scoped"| autoloadGenerator["ScoperAutoloadGenerator"]
    autoloadGenerator --> scoperAutoload[/"vendor/scoper-autoload.php<br/>class and function aliases"/]
```

During scoping, the identifier recorders register the exposed classes and functions
they encounter in a `Symbol\SymbolRecorder`. For a function declaration,
`FunctionIdentifierRecorder` also records the parameters its alias must
declare to pass references on. Once all files are scoped,
`Autoload\ScoperAutoloadGenerator` uses this recorder to generate
`vendor/scoper-autoload.php`, which declares the
[class and function aliases][autoload-aliases] that make the exposed symbols
available under their original names. It also makes sure that the files
Composer autoloads for the scoped code are loaded, even when the original files,
which have the same Composer hash, were loaded already.


<br />
<hr />

« [Limitations](limitations.md#limitations) • [Table of Contents](../README.md#table-of-contents) »


[autoload-aliases]: further-reading.md#autoload-aliases
[configuration]: configuration.md#configuration
[excluded-symbols]: configuration.md#excluded-symbols
[exposed-symbols]: configuration.md#exposed-symbols
[fidry-console]: https://github.com/theofidry/console
[patchers]: configuration.md#patchers
[php-parser]: https://github.com/nikic/PHP-Parser
[phpstorm-stubs]: https://github.com/JetBrains/phpstorm-stubs
