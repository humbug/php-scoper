## Architecture

1. [System architecture](#system-architecture)
    1. [Main components](#main-components)
    1. [A run of `add-prefix`, step by step](#a-run-of-add-prefix-step-by-step)
1. [Code transformation process](#code-transformation-process)
    1. [Scopers](#scopers)
    1. [Scoping PHP files](#scoping-php-files)
1. [Configuration decision flow](#configuration-decision-flow)
    1. [Resolving the configuration](#resolving-the-configuration)
    1. [Deciding whether to prefix a symbol](#deciding-whether-to-prefix-a-symbol)
1. [Reflector](#reflector)
    1. [Internal symbols](#internal-symbols)
    1. [Enriched Reflector](#enriched-reflector)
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

The diagram shows how a run of the main command, `add-prefix`, goes through
the system. It moves through three stages: load the configuration, scope each
file, then write the files and the scoper autoload.

```mermaid
flowchart TB
    user(["User"]) -->|"php-scoper add-prefix"| cli

    subgraph console ["Console layer"]
        cli["bin/php-scoper<br/>Console\Application"]
        cmd["AddPrefixCommand"]
        loader["ConfigLoader"]
        consoleScoper["ConsoleScoper"]
        cli --> cmd
        cmd --> loader
        cmd --> consoleScoper
    end

    subgraph config ["Configuration"]
        file[/"scoper.inc.php"/]
        factory["ConfigurationFactory"]
        configuration["Configuration<br/>prefix, files, patchers,<br/>SymbolsConfiguration"]
        file --> factory --> configuration
    end

    subgraph scoping ["Scoping"]
        scoperFactory["StandardScoperFactory"]
        chain["Scoper chain<br/>PHP, Composer, Symfony, patchers"]
        reflector["EnrichedReflector<br/>should this symbol be prefixed?"]
        registry["SymbolsRegistry<br/>exposed symbols seen so far"]
        scoperFactory --> chain
        chain -->|asks| reflector
        chain -->|records| registry
    end

    subgraph output ["Output directory"]
        scopedFiles[/"Scoped files"/]
        autoload[/"vendor/scoper-autoload.php"/]
    end

    loader --> factory
    configuration --> consoleScoper
    consoleScoper --> scoperFactory
    consoleScoper -->|"one file at a time"| chain
    chain --> scopedFiles
    registry --> autoloadGen["ScoperAutoloadGenerator"] --> autoload
```

#### Main components

| Component | Where | Role |
|---|---|---|
| Console application | `Console\Application`, `Console\Command\*` | The CLI, built on [fidry/console][fidry-console]. Commands: `add-prefix` (the main one), `init`, `inspect` and `inspect-symbol`. |
| Service container | `Container` | Wires the services by hand and creates them lazily. There is no dependency injection framework. |
| Configuration | `Configuration\*` | `ConfigurationFactory` turns `scoper.inc.php` into a `Configuration`: the prefix, the files to scope, the patchers and the `SymbolsConfiguration` (exposed and excluded symbols). |
| Console scoper | `Console\ConsoleScoper` | Runs the scoping: maps each input file to its output path, scopes it, writes it and finally writes the scoper autoload. |
| Scopers | `Scoper\*` | Turn the contents of one file into its scoped contents. See [Scopers](#scopers). |
| PHP-Parser integration | `PhpParser\*` | Parses PHP code, rewrites the syntax tree with node visitors and prints it back. See [Scoping PHP files](#scoping-php-files). |
| Reflector | `Symbol\Reflector`, `Symbol\EnrichedReflector` | Decides whether a symbol must be prefixed. See [Reflector](#reflector). |
| Symbols registry and autoload | `Symbol\SymbolsRegistry`, `Autoload\*` | Collect the exposed symbols and generate `scoper-autoload.php`. See [Exposed symbols](#exposed-symbols-and-the-scoper-autoload). |

#### A run of `add-prefix`, step by step

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Cmd as AddPrefixCommand
    participant Loader as ConfigLoader
    participant CS as ConsoleScoper
    participant Scoper as Scoper chain
    participant FS as Output directory

    User->>Cmd: php-scoper add-prefix [paths] [options]
    Cmd->>Loader: load the configuration
    Loader-->>Cmd: Configuration
    Cmd->>FS: delete the existing output directory (asks first, unless --force)
    Cmd->>CS: scope(configuration, output directory)
    CS->>CS: create the scoper chain and an empty SymbolsRegistry
    loop for each file to scope
        CS->>Scoper: scope(file path, contents)
        alt scoped successfully
            Scoper-->>CS: scoped contents
        else PHP-Parser cannot parse the file
            Scoper-->>CS: error, logged as a warning
            Note over CS: keeps the original contents
        else any other error
            Note over CS: stops the run, unless --continue-on-failure
        end
        CS->>FS: write the file, keeping its permissions
    end
    CS->>FS: copy the excluded files unchanged
    CS->>FS: write vendor/scoper-autoload.php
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
    input(["File path + contents"]) --> isPhp{"Is it a PHP file?<br/>.php extension, an opening PHP tag<br/>or a PHP shebang"}
    isPhp -->|yes| php["PhpScoper<br/>parse, rewrite, print"]
    isPhp -->|no| isJson{"Is it a composer.json?"}
    isJson -->|yes| json["JsonFileScoper<br/>prefixes the autoload configuration"]
    isJson -->|no| isInstalled{"Is it vendor/composer/<br/>installed.json?"}
    isInstalled -->|yes| installed["InstalledPackagesScoper<br/>prefixes each package's autoload"]
    isInstalled -->|no| isSymfony{"Is it a Symfony YAML or<br/>XML service configuration?"}
    isSymfony -->|yes| symfony["SymfonyScoper<br/>prefixes the class names"]
    isSymfony -->|no| null["NullScoper<br/>unchanged"]

    php --> patch
    json --> patch
    installed --> patch
    symfony --> patch
    null --> patch

    patch["PatchScoper<br/>runs every patcher on the result"] --> result(["Scoped contents"])
```

`PatchScoper` wraps the whole chain, so the patchers run on every file, after
the other scopers. The patchers are the built-in ones (`ComposerPatcher`,
`SymfonyParentTraitPatcher` and `SymfonyPatcher`), followed by the
[patchers][patchers] from the configuration. They fix the cases that
PHP-Scoper cannot detect on its own, such as a class name built from a string
at runtime.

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

`PhpParser\TraverserFactory` registers the node visitors. Their order
matters, as each visitor relies on the work of the previous ones: for
example, names must be resolved before they can be prefixed.

Most of the work is not in rewriting the tree but in deciding _whether_ a
name should be prefixed. The visitors delegate that decision to the
[Reflector](#reflector), as described in the next section.


### Configuration decision flow

The configuration drives two kinds of decisions. Some are made once at the
start of a run (which configuration file, which prefix, which files). The
others are made for every symbol the scoper meets (prefix it or not).

#### Resolving the configuration

Each setting can come from a command-line option, the configuration file or a
default value. A command-line option always wins over the configuration file.

```mermaid
flowchart TD
    start(["php-scoper add-prefix"]) --> noConfig{"--no-config?"}
    noConfig -->|yes| none["No configuration file"]
    noConfig -->|no| configOpt{"--config given?"}
    configOpt -->|yes| custom["Use that file"]
    configOpt -->|no| exists{"scoper.inc.php exists<br/>in the working directory?"}
    exists -->|yes| default["Use scoper.inc.php"]
    exists -->|no| init["Run the init command,<br/>which offers to create one"] --> none

    none --> factory
    custom --> factory
    default --> factory
    factory["ConfigurationFactory<br/>validates the keys, adds the built-in patchers,<br/>reads the files from the finders and the path arguments"]

    factory --> prefixOpt{"--prefix given?"}
    prefixOpt -->|yes| p1["Use --prefix"]
    prefixOpt -->|no| prefixCfg{"prefix in the file?"}
    prefixCfg -->|yes| p2["Use the configured prefix"]
    prefixCfg -->|no| p3["Generate a random prefix<br/>_PhpScoper + 12 hex characters"]

    p1 --> outOpt
    p2 --> outOpt
    p3 --> outOpt
    outOpt{"--output-dir given?"}
    outOpt -->|yes| o1["Use --output-dir"]
    outOpt -->|no| outCfg{"output-dir in the file?"}
    outCfg -->|yes| o2["Use the configured output-dir"]
    outCfg -->|no| o3["Use build/"]

    o1 --> done(["Configuration ready"])
    o2 --> done
    o3 --> done
```

The files to scope are the union of the configured `finders` and the paths
passed as arguments. The files listed in `exclude-files` are copied to the
output directory unchanged.

The symbol settings (`exclude-*`, `expose-*` and `expose-global-*`) end up in
the `SymbolsConfiguration`, which the next step uses. The
[configuration reference][configuration] describes each key.

#### Deciding whether to prefix a symbol

Every time a node visitor meets a class, function or constant, it asks the
`EnrichedReflector` what to do with it. The answer is one of three outcomes:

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
    sym(["Class or function<br/>e.g. Acme\Foo"]) --> exNs{"In an excluded namespace?<br/>exclude-namespaces"}
    exNs -->|yes| untouched["Leave untouched"]
    exNs -->|no| internal{"Internal or excluded symbol?<br/>PHP and extensions, or<br/>exclude-classes / exclude-functions"}
    internal -->|yes| untouched
    internal -->|no| global{"In the global namespace and<br/>expose-global-classes /<br/>expose-global-functions on?"}
    global -->|yes| exposed["Prefix and expose"]
    global -->|no| listed{"Listed in<br/>expose-classes / expose-functions?"}
    listed -->|yes| exposed
    listed -->|no| exposedNs{"In an exposed namespace?<br/>expose-namespaces"}
    exposedNs -->|yes| exposed
    exposedNs -->|no| prefix["Prefix"]
```

Exclusion always wins over exposure: a class that is both excluded and
exposed is left untouched.

Constants follow the same rules with one difference. PHP has no way to alias
a constant, so an exposed constant cannot be prefixed and aliased like a
class. Instead, it is **kept under its original name**: its `const` statement
is replaced by a `define()` call with the original fully qualified name. For
the same reason, internal constants and the ones listed in `exclude-constants`
are treated as exposed constants.

The rules above live in `Symbol\EnrichedReflector`. The node visitors add
context on top of them. For example, `NameStmtPrefixer` does not prefix a name
that is already prefixed, or that a `use` statement already covers.


### Reflector

#### Internal symbols

`Symbol\Reflector` identifies _internal_ symbols, i.e. the classes, functions
and constants provided by PHP itself or by a PHP extension. Internal symbols
are never prefixed, as prefixing `strlen()` or `\Exception` would break the
code.

This list cannot be derived from the PHP runtime running PHP-Scoper, as it
depends on the PHP version and the installed extensions. Instead, it is built
from [JetBrains/phpstorm-stubs][phpstorm-stubs] (`PhpStormStubsMap`), which
covers all PHP versions and the most common extensions.

As the stubs are not always complete or up to date, missing symbols are
declared manually in `Reflector` (`MISSING_CLASSES`, `MISSING_FUNCTIONS` and
`MISSING_CONSTANTS`). This is notably required when a new PHP version
introduces new symbols. Additions should be covered in
`tests/Symbol/Reflector/PhpStormStubsReflectorTest.php`.

Users can extend the list of internal symbols with the
[excluded symbols][excluded-symbols] configuration:
`Symbol\EnrichedReflectorFactory` adds them to the `Reflector`.

As PHP-Scoper scopes itself, the phpstorm-stubs package also requires special
handling when building the PHAR: the stub files must not be scoped, whereas the
namespace of the stubs map must be. The scripts in `res/`, used in
`scoper.inc.php`, take care of this.

#### Enriched Reflector

`Symbol\EnrichedReflector` combines the `Reflector` with the user's
`SymbolsConfiguration` to answer the questions the node visitors ask, for
example "should this class be prefixed?" or "is this function exposed?". It
takes into account:

- the excluded and exposed namespaces (exclusion takes priority);
- the internal symbols;
- the exposed symbols;
- whether the symbols of the global namespace should be exposed.

[Deciding whether to prefix a symbol](#deciding-whether-to-prefix-a-symbol)
shows how these combine.


### Exposed symbols and the scoper autoload

An [exposed symbol][exposed-symbols] is prefixed like any other symbol, but
must remain accessible under its original name.

```mermaid
flowchart LR
    files(["Files being scoped"]) --> recorders["Symbol recorders<br/>ClassIdentifierRecorder,<br/>FunctionIdentifierRecorder"]
    recorders -->|"register exposed<br/>classes and functions"| registry["SymbolsRegistry"]
    registry -->|"once all files<br/>are scoped"| generator["ScoperAutoloadGenerator"]
    generator --> autoload[/"vendor/scoper-autoload.php<br/>class and function aliases"/]
```

During scoping, the symbol recorders register the exposed classes and functions
they encounter in a `Symbol\SymbolsRegistry`. Once all files are scoped,
`Autoload\ScoperAutoloadGenerator` uses this registry to generate
`vendor/scoper-autoload.php`, which declares the
[class and function aliases][autoload-aliases] that make the exposed symbols
available under their original names.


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
