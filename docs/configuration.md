## Configuration

- [Prefix](#prefix)
- [PHP-Version](#php-version)
- [Preserve formatting](#preserve-formatting)
- [Output directory](#output-directory)
- [Finders and paths](#finders-and-paths)
- [Patchers](#patchers)
- [Excluded files](#excluded-files)
- [Symbols](#symbols)
- [Internal symbols](#internal-symbols)
    - [Internal classes](#internal-classes)
    - [Internal functions](#internal-functions)
    - [Internal constants](#internal-constants)
- [Excluded symbols](#excluded-symbols)
- [Excluding namespaces](#excluding-namespaces)
- [Exposed symbols](#exposed-symbols)
    - [Exposing namespaces](#exposing-namespaces)
    - [Exposing classes](#exposing-classes)
    - [Exposing functions](#exposing-functions)
    - [Exposing constants](#exposing-constants)
- [Symbols summary](#symbols-summary)

For more granular configuration, you can create a `scoper.inc.php` file by
running `php-scoper init`. A different file or location can be passed with the
`--config` option.

Complete configuration reference (each entry is detailed below):

```php
<?php declare(strict_types=1);

// scoper.inc.php

/** @var Symfony\Component\Finder\Finder $finder */
$finder = Isolated\Symfony\Component\Finder\Finder::class;

return [
    'prefix' => null,           // string|null
    'php-version' => null,      // string|null
    'preserve-formatting' => true, // bool
    'output-dir' => null,       // string|null
    'finders' => [],            // list<Finder>
    'patchers' => [],           // list<callable(string $filePath, string $prefix, string $contents, ScopingContext $context): string>

    'exclude-files' => [],      // list<string>
    'exclude-namespaces' => [], // list<string|regex>
    'exclude-constants' => [],  // list<string|regex>
    'exclude-classes' => [],    // list<string|regex>
    'exclude-functions' => [],  // list<string|regex>

    'expose-global-constants' => true,   // bool
    'expose-global-classes' => true,     // bool
    'expose-global-functions' => true,   // bool

    'expose-namespaces' => [], // list<string|regex>
    'expose-constants' => [],  // list<string|regex>
    'expose-classes' => [],    // list<string|regex>
    'expose-functions' => [],  // list<string|regex>
];
```


### Prefix

The prefix used to isolate the code. If `null` or `''` (empty string) is given,
a random prefix is generated automatically.


### PHP Version

The PHP version provided is used to configure the underlying [PHP-Parser] parser and printer.

The parser version determines which code it can understand: for example, a parser configured for PHP 8.2 will not
understand a PHP 8.3 construct such as typed class constants. However, which symbols are considered internal remains
unchanged: the function `json_validate()` is considered internal even if the parser is configured for PHP 8.2.

The printer version affects the code style. For example, nowdocs and heredocs are indented if the printer's PHP
version is higher than 7.4, and are formatted without indentation otherwise.

If `null` or `''` (empty string) is given, the host version is used for the parser and 7.2 for the printer. This
allows PHP-Scoper to scope a PHP 7.2-compatible codebase without breaking its compatibility, even when the host runs a
newer version.


### Preserve formatting

By default, the scoped code keeps the formatting of the original code: only the
parts PHP-Scoper changes are re-printed, the rest is kept as it is, including
its spacing and blank lines. This makes the scoped code easier to compare with the
original one.

Keeping the formatting has a cost: PHP-Scoper needs to copy the parsed code
before changing it. If you do not need it, set `preserve-formatting` to `false`
to print the scoped code with the [PHP-Parser] standard pretty printer instead.

Files mixing PHP and HTML, for example templates, are always printed with the
standard pretty printer rather than preserving the formatting.


### Output directory

The base output directory in which the prefixed files are generated. A relative
path is relative to the directory of the configuration file, so the result does
not depend on the directory PHP-Scoper is run from. If `null` is given, `build`
is used, relative to the working directory.

This setting is overridden by the command-line option of the same name, if
present. A relative path given to `--output-dir` is relative to the working
directory, like any other command-line path.


### Finders and paths

By default, `php-scoper scope` prefixes all relevant code found in the
current working directory. You can, however, define which files should be
scoped by using [Finders][symfony_finder] in the configuration:

```php
<?php declare(strict_types=1);

// scoper.inc.php

/** @var Symfony\Component\Finder\Finder $finder */
$finder = Isolated\Symfony\Component\Finder\Finder::class;

return [
    'finders' => [
        $finder::create()->files()->in('src'),
        $finder::create()
            ->files()
            ->ignoreVCS(true)
            ->notName('/LICENSE|.*\\.md|.*\\.dist|Makefile|composer\\.json|composer\\.lock/')
            ->exclude([
                'doc',
                'test',
                'test_old',
                'tests',
                'Tests',
                'vendor-bin',
            ])
            ->in('vendor'),
        $finder::create()->append([
            'bin/php-scoper',
            'composer.json',
        ])
    ],
];
```

In addition to the finders, you can pass any path directly to the command:

```
php-scoper scope file1.php bin/file2.php
```

Paths added manually are appended to those found by the finders.

If you are using [Box][box], all the (non-binary) files it includes are used
instead of the `finders` setting.


### Patchers

When scoping PHP files, some of the code being scoped may reference the
original namespace indirectly, for example through strings or string
manipulation. PHP-Scoper has limited support for prefixing such strings, so you
may need to define `patchers`: one or more callables in the `scoper.inc.php`
configuration file that can be used to replace parts of the code being scoped.

Here is a simple example:

* Class names in strings.

Consider instantiating a class whose name is built from a known namespace and
a class name selected at runtime, for example:

```php
$type = 'Foo'; // determined at runtime
$class = 'Humbug\\Format\\Type\\' . $type;
```

If the `Humbug` namespace were scoped to `PhpScoperABC\Humbug`, the snippet
above would fail, as PHP-Scoper cannot interpret it as a namespaced class. To
complete the scoping successfully, a) the problem must be located and b) the
offending line replaced.

The patched code that resolves this issue could be:

```php
$type = 'Foo'; // determined at runtime
$scopedPrefix = explode('\\', __NAMESPACE__)[0];
$class = $scopedPrefix . '\\Humbug\\Format\\Type\\' . $type;
```

This and similar issues *may* arise after scoping and can be debugged by
running the scoped code and checking for errors. For this purpose, it is
recommended to have a few end-to-end tests that validate the scoped code or
PHARs.

Such a change can be applied by defining a suitable patcher in
`scoper.inc.php`:

```php
<?php declare(strict_types=1);

// scoper.inc.php

use Humbug\PhpScoper\Patcher\ScopingContext;

return [
    'patchers' => [
        static function (string $filePath, string $prefix, string $contents, ScopingContext $context): string {
            if ($filePath !== '/path/to/offending/file') {
                return $contents;
            }

            $patchedContents = str_replace(
                '$class = \'Humbug\\\\Format\\\\Type\\\\\' . $type;',
                '$class = \'' . $prefix . '\\\\Humbug\\\\Format\\\\Type\\\\\' . $type;',
                $contents,
                count: $count,
            );

            if (0 === $count) {
                $context->getLogger()->warning(
                    sprintf('The patcher found nothing to patch in "%s".', $filePath),
                );
            }

            return $patchedContents;
        },
    ],
];
```

To check whether your patcher works as expected on a specific file, you can inspect the scoping result for that
file with the `inspect` command:

```shell
php-scoper inspect /path/to/offending/file
```

#### Scoping context

A patcher often needs to know how PHP-Scoper treats a symbol, for example to
prefix a class name in a docblock only if PHP-Scoper prefixes that class too.
For this, PHP-Scoper passes a fourth argument to each patcher: a
`Humbug\PhpScoper\Patcher\ScopingContext`, as in the example above. It gives
you:

- `getPhpVersion()`: the PHP version used to parse the code, as a
  `PhpParser\PhpVersion`. It is the `--php-version` option if given, otherwise
  the `php-version` setting, otherwise the PHP version running PHP-Scoper.
- `shouldPreserveFormatting()`: whether the scoped code was printed keeping
  the formatting of the original code, as set by the `preserve-formatting`
  setting.
- `getSymbolsConfiguration()`: the symbols configuration, as a
  `Humbug\PhpScoper\Configuration\SymbolsConfiguration`: the namespaces and
  symbols you excluded or exposed.
- `getSymbolReflector()`: a `Humbug\PhpScoper\Symbol\Reflector\SymbolReflector`, which
  tells you whether a class, function or constant is internal, excluded or
  exposed, according to your configuration.
- `getLogger()`: a PSR-3 `Psr\Log\LoggerInterface`, for example to warn about
  code your patcher could not patch. Once the scoping is done, the `scope`
  command lists the messages logged there under "Patchers produced N
  messages", each with its level. Which messages it lists depends on the
  verbosity: the levels `emergency` to `warning` by default, `notice` with
  `-v`, `info` with `-vv` and `debug` with `-vvv`. With `--quiet`, it lists
  none. Logging a message, even an error, does not make the command fail: to
  stop the scoping, throw an exception instead.

A closure declared with only three parameters keeps working: PHP ignores the
extra argument. A class implementing `Humbug\PhpScoper\Patcher\Patcher` must
declare the fourth parameter, as the interface requires it.

The context only describes the configuration. It does not list the symbols
PHP-Scoper recorded while scoping, as PHP-Scoper patches each file right after
scoping it, before the other files are scoped.

The PHP-Scoper PHAR prefixes its own code and the code it ships, such as
PHP-Parser. To use one of the classes above in a type declaration, use its
alias in the `Isolated` namespace, as you would use
`Isolated\Symfony\Component\Finder\Finder` for the finders:

- `Isolated\Humbug\PhpScoper\Patcher\Patcher`
- `Isolated\Humbug\PhpScoper\Patcher\ScopingContext`
- `Isolated\Humbug\PhpScoper\Configuration\SymbolsConfiguration`
- `Isolated\Humbug\PhpScoper\Symbol\NamespaceRegistry`
- `Isolated\Humbug\PhpScoper\Symbol\SymbolRegistry`
- `Isolated\Humbug\PhpScoper\Symbol\Reflector\SymbolReflector`
- `Isolated\PhpParser\PhpVersion`
- `Isolated\Psr\Log\LoggerInterface`

The aliases also exist when PHP-Scoper is installed with Composer, so the same
configuration works in both cases:

```php
use Isolated\Humbug\PhpScoper\Patcher\ScopingContext;
use Isolated\PhpParser\PhpVersion;

$getPhpVersion = static fn (ScopingContext $context): PhpVersion => $context->getPhpVersion();
```

#### When a patcher fails

A patcher fails when it throws an exception or an error. Patching is part of
scoping a file, so the file then counts as a file that could not be scoped:

- By default, the `scope` command stops, removes the output directory and exits
  with an error that shows the exception of the patcher.
- With `--continue-on-failure`, the `scope` command copies the file unchanged,
  that is neither scoped nor patched, and goes on with the other files. It
  still exits successfully, so check its warnings, for example: `Prefixed 1 of
  2 files. 1 file could not be scoped and was copied unchanged.`

To see the full error for a given file, run the `inspect` command on it.

To report a problem without failing, for example code your patcher expected but
did not find, log a warning with the logger of the scoping context instead, as
the example above does.


### Excluded files

The contents of the files listed in `exclude-files` are left untouched during
scoping. A relative path is relative to the directory of the configuration file.


### Symbols

By default, every symbol (class, function or constant) is prefixed, both where
it is declared and where it is used. The exceptions are:

- [Internal symbols](#internal-symbols), i.e. the symbols provided by PHP
  itself or by a PHP extension, whose usages are left untouched.
- The symbols listed in `exclude-classes`, `exclude-functions` and
  `exclude-constants` (see [Excluded symbols](#excluded-symbols)), which are
  treated like internal symbols.
- The symbols belonging to an [excluded namespace](#excluding-namespaces),
  which are left entirely untouched, declarations included.
- [Exposed symbols](#exposed-symbols), which are prefixed but remain available
  under their original name.

By default, the symbols of the global namespace are exposed (see the
`expose-global-constants`, `expose-global-classes` and `expose-global-functions`
settings in [Exposed symbols](#exposed-symbols)).

If a symbol is both excluded and exposed, the exclusion takes precedence. The
[summary](#symbols-summary) gives an overview of the possible cases.

The names and regexes of these settings are matched case-insensitively, like
PHP does for namespace, class and function names. The short name of a constant
is the exception: `'Acme\FOO'` matches `acme\FOO` but not `Acme\foo`. A regex
does not follow this exception: see
[Constant names matched by a regex][constant-names-matched-by-a-regex].

To check how your configuration treats a given symbol, use the
`inspect-symbol` command:

```shell
php-scoper inspect-symbol PHP_EOL constant
```

```
…

Inspecting the symbol PHP_EOL for type constant:

 * Internal: true
 * Exposed:  true
```

The type (`class`, `function` or `constant`) is optional. If it is omitted,
the symbol is inspected as each type. As with the other commands, the
configuration file defaults to `scoper.inc.php`, and a different one can be
passed with `--config`.

"Internal" covers both the internal symbols and the symbols listed in
`exclude-classes`, `exclude-functions` and `exclude-constants`. Excluded
namespaces are not taken into account for it. A symbol in an excluded
namespace is, however, reported as not exposed, since the exclusion takes
precedence.


### Internal symbols

Internal symbols are the classes, functions and constants provided by PHP
itself or by a PHP extension, e.g. `strlen`, `Stringable` or `PHP_EOL`. Their
usages are never prefixed, since prefixing `strlen()` or `\Exception` would
break the code.

The list of internal symbols is static. It consists of the symbols known to the
[PhpStorm stubs][phpstorm-stubs], which cover all PHP versions and the most
common extensions, supplemented by PHP-Scoper with the symbols missing from the
stubs. It therefore depends neither on the PHP version or extensions loaded
when running PHP-Scoper, nor on the configured [PHP version](#php-version). A
symbol from an extension unknown to the stubs is prefixed even if the extension
is loaded, e.g. `new \SomeExtensionClass()` becomes
`new \Humbug\SomeExtensionClass()`. Use the [`inspect-symbol`](#symbols)
command to check whether a symbol is recognised as internal. If it is not, add
it to the [excluded symbols](#excluded-symbols) (and consider reporting it).

PHP-Scoper may also encounter the declaration of an internal symbol, typically
in a polyfill. As with any other file, the declaration is prefixed: the
namespace _needs_ to be added so as not to break autoloading. Wrapping the
declaration in a non-namespaced block could work, but is tricky and has not
been implemented so far (proofs of concept are welcome). How PHP-Scoper handles
the declaration depends on the kind of symbol, as described in the following
sections.


### Internal classes

The usages of internal classes are left untouched.

If PHP-Scoper encounters the declaration of an internal class, for example:

```php
<?php

// No namespace: this is the global namespace

if (\PHP_VERSION_ID < 80000) {
    interface Stringable { public function __toString(): string; }
}
```

the declaration is prefixed. Since the usages of `Stringable` are left
untouched, PHP-Scoper also aliases `Humbug\Stringable` to `Stringable`, as it
does for [exposed classes](#exposing-classes):

```php
<?php

namespace Humbug;

if (\PHP_VERSION_ID < 80000) {
    interface Stringable
    {
        public function __toString(): string;
    }
    \class_alias('Humbug\Stringable', 'Stringable', \false);
}
```

The Composer autoloader only knows about `Humbug\Stringable`, so the alias
would never be declared when the code uses `Stringable`. PHP-Scoper therefore
also registers `Stringable` in `vendor/scoper-autoload.php`, as it does for
[exposed classes](#exposing-classes): if `Stringable` does not exist, it loads
`Humbug\Stringable`, which declares the alias.

PHP-Scoper aliases the declaration of an internal trait or enum the same way.


### Internal functions

The usages of internal functions are left untouched. Unqualified calls, e.g.
`strlen()` in a namespace, are not made fully qualified, as PHP still falls
back to the global function.

If PHP-Scoper encounters the declaration of an internal function, for example:

```php
<?php

// No namespace: this is the global namespace

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool { /* ... */ }
}
```

the declaration is prefixed, and the `function_exists()` check is extended to
the prefixed function:

```php
<?php

namespace Humbug;

if (!\function_exists('str_contains') && !\function_exists('Humbug\str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        /* ... */
    }
}
```

The usages of `str_contains` are left untouched, so on a PHP version without
`str_contains` they would call a function that does not exist. PHP-Scoper
therefore also declares `str_contains` in `vendor/scoper-autoload.php`, as it
does for [exposed functions](#exposing-functions):

```php
// reformatted for better readability
if (!function_exists('str_contains')) {
    function str_contains(...$args) {
        return \Humbug\str_contains(...$args);
    }
}
```


### Internal constants

PHP-Scoper treats internal constants as [exposed constants](#exposing-constants),
except for how their usages are written:

- Their usages are not prefixed. In a namespace, an unqualified usage, e.g.
  `PHP_EOL`, is left as is, as for [internal functions](#internal-functions).
  PHP first looks for the constant in the current namespace and falls back to
  the global one, so leaving the usage untouched keeps the meaning it had
  before scoping.
- Their declarations are converted into `define()` statements that use their
  original name, so no alias is needed. For example, `const E_USER_DEPRECATED = 16384;`
  becomes `\define('E_USER_DEPRECATED', 16384);`, while
  `define('E_USER_DEPRECATED', 16384);` keeps its name.

For example:

```php
<?php

namespace Acme;

const E_ALL = 1;

echo PHP_EOL;   // The internal constant \PHP_EOL
echo E_ALL;     // Acme\E_ALL, which takes precedence over the internal \E_ALL
```

becomes:

```php
<?php

namespace Humbug\Acme;

const E_ALL = 1;
echo PHP_EOL;   // Still the internal constant \PHP_EOL
echo E_ALL;     // Humbug\Acme\E_ALL
```

Code from the global namespace is different: PHP-Scoper moves it into the
prefix namespace, so an unqualified `PHP_EOL` there becomes `\PHP_EOL`.
Otherwise PHP would look for `Humbug\PHP_EOL` first.

The constants listed in `exclude-constants` are handled in the same way, with
one exception for namespaced constants: see [Exposing constants](#exposing-constants).

PHP evaluates a fully qualified internal constant such as `\PHP_EOL` when it
compiles the file, but an unqualified one in a namespace only when the code
runs. The difference is negligible for most code. If you want the usages fully
qualified, run the `native_constant_invocation` rule of
[PHP-CS-Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer) on the scoped code.

Unlike class and function names, constant names are case-sensitive: `PHP_EOL`
is internal but `php_eol` is not.


### Excluded symbols

Symbols can be marked as excluded as follows:

```php
<?php declare(strict_types=1);

// scoper.inc.php

return [
    'exclude-namespaces' => ['WP', '/regex/'],
    'exclude-classes' => ['WP_Error', '/regex/'],
    'exclude-functions' => ['trigger_deprecation', '/regex/'],
    'exclude-constants' => ['ABSPATH', '/regex/'],
];
```

`exclude-classes`, `exclude-functions` and `exclude-constants` extend the list
of [internal symbols](#internal-symbols). Their usages are left untouched, and
their declarations in the global namespace, such as `trigger_deprecation` in
`symfony/deprecation-contracts`, are aliased (classes and functions) or
declared with `define()` (constants).

For example, with `'exclude-functions' => ['trigger_deprecation']`, the usages
of `trigger_deprecation` are not prefixed:

```php
<?php

namespace Acme;

use function trigger_deprecation;   // Not turned into Humbug\trigger_deprecation

trigger_deprecation('acme/foo', '1.2', 'Foo is deprecated.');
```

Its declaration in `symfony/deprecation-contracts` is prefixed like the one of
an [internal function](#internal-functions):

```php
<?php

namespace Humbug;

if (!\function_exists('trigger_deprecation') && !\function_exists('Humbug\trigger_deprecation')) {
    function trigger_deprecation(string $package, string $version, string $message, mixed ...$args): void
    {
        // ...
    }
}
```

and `vendor/scoper-autoload.php` declares `trigger_deprecation` so that the
usages keep working:

```php
// reformatted for better readability
if (!function_exists('trigger_deprecation')) {
    function trigger_deprecation(...$args) {
        return \Humbug\trigger_deprecation(...$args);
    }
}
```

`exclude-namespaces` leaves both the usages and the declarations of the symbols
in the namespace untouched (see [Excluding namespaces](#excluding-namespaces)).

No alias is added for excluded classes or functions declared outside the global
namespace. If `Acme\Foo` is excluded but the `Acme` namespace is not, its
declaration becomes `Humbug\Acme\Foo` while its usages remain `Acme\Foo`, which
breaks the code. In that case, exclude the namespace instead.

**WARNING**: This exclusion feature should be used with great care, as it can easily break
Composer autoloading. For example, given the following package:

```json
{
    "autoload": {
        "psr-4": {
            "PHPUnit\\": "src"
        }
    }
}
```

If you exclude the namespace `PHPUnit\Framework`, autoloading for this package
will be broken*. For it to work, the whole `PHPUnit` package would need to be
excluded.

*: With the regular Composer autoloader.

It is recommended to use excluded symbols only for:

- symbols missing from the [PhpStorm stubs][phpstorm-stubs] shipped with
  PHP-Scoper, e.g. those of a PHP extension the stubs do not cover;
- symbols loaded by external code, outside the control of the scoped code,
  e.g. the WordPress functions and classes available to a WordPress plugin.


### Excluding namespaces

When excluding a namespace by name, for example `'PHPUnit\Framework'`, any
symbol belonging to that namespace **or its sub-namespaces** is excluded. For
example, the class `'PHPUnit\Framework\TestCase\CommandTestCase'` would also be
excluded.

As a result, registering the namespace name `''` excludes every symbol.

To exclude symbols from the global namespace only, use the regex `/^$/`: regexes
exclude only the namespaces they match.


### Exposed symbols

PHP-Scoper's goal is to ensure that all of a project's code lies in a
distinct PHP namespace. However, you may want to share a common API between
the bundled code of your PHAR and the consumer code. For example, if you have
a PHPUnit PHAR with isolated code, you still want the PHAR to be able to
understand the `PHPUnit\Framework\TestCase` class.

Symbols can be marked as exposed as follows:

```php
<?php declare(strict_types=1);

// scoper.inc.php

return [
    'expose-global-constants' => false,
    'expose-global-classes' => false,
    'expose-global-functions' => false,

    'expose-namespaces' => ['PHPUnit\Framework', '/regex/'],
    'expose-classes' => ['PHPUnit\Configuration', '/regex/'],
    'expose-functions' => ['PHPUnit\execute_tests', '/regex/'],
    'expose-constants' => ['PHPUnit\VERSION', '/regex/'],
];
```

Notes:
- Exposing a namespace also exposes its sub-namespaces.
- Exposing symbols will most likely require PHP-Scoper to adjust the Composer
  autoloader. To do so with minimal conflicts, PHP-Scoper dumps everything
  necessary into `vendor/scoper-autoload.php` (which calls `vendor/autoload.php`).
  Remember to update the require statements of your scoped code to use this
  file instead. This is done automatically by [Box][box] if you use it with the
  [`PhpScoper` compactor][php-scoper-integration].

Bear in mind that a symbol may not be exposed in the way you expect. More
details about the internals, which you will need if you have to dig into the
scoped code, are given below.

If a symbol is both excluded and exposed, the exclusion takes precedence (see
[Symbols](#symbols)). For example, if you expose the class `Acme\Foo` but the
`Acme` namespace is excluded, `Acme\Foo` is left untouched and is _not_
exposed.

### Exposing namespaces

Namespaces are configured in the same way as when [excluding namespaces](#excluding-namespaces).

Symbols are exposed as described in the following sections.


### Exposing classes

To avoid autoloading issues, exposed classes are prefixed as usual in the
codebase, but an alias from the original symbol to the newly prefixed one is
registered.

Interfaces, traits and enums are exposed the same way: list them in
`expose-classes` too. For example, with the enum `Acme\Status` exposed, code
outside the scoped build can still call `Acme\Status::from('draft')`.

For example, if the following file is scoped with the class `Acme\Foo` exposed:

```php
<?php

namespace Acme;

class Foo {}
```

The prefixed code will look something like this:

```php
<?php

namespace Humbug\Acme;

class Foo {}

\class_alias('Humbug\\Acme\\Foo', 'Acme\\Foo', \false);
```

In `vendor/scoper-autoload.php`, a `class_exists` statement is registered to
trigger the added `class_alias` statement:

```php
<?php

// scoper-autoload.php @generated by PhpScoper

$loader = require_once __DIR__.'/autoload.php';

class_exists('Humbug\\Acme\\Foo');   // Triggers the auto-loading of
                                     // `Humbug\Acme\Foo` **AFTER** the
                                     // Composer autoload is registered

return $loader;
```


### Exposing functions

The mechanism is very similar to the one used for classes. However, since
there is no equivalent of `class_alias` for functions, the function is declared
again under the correct name.

For example, if the following file is scoped with the function `dd` exposed:

```php
<?php

// No namespace: this is the global namespace

if (!function_exists('dd')) {
    function dd($args) {...}
}
```

The file is scoped as usual:

```php
<?php

namespace PhpScoperPrefix;

if (!function_exists('PhpScoperPrefix\dd')) {
    function dd($args) {...}
}
```

The following function, which serves as an alias, is then declared in the
`scoper-autoload.php` file:

```php
<?php

// scoper-autoload.php @generated by PhpScoper

$loader = require_once __DIR__.'/autoload.php';

if (!function_exists('dd')) {
    function dd(...$args) {
        return \PhpScoperPrefix\dd(...$args);
    }
}

return $loader;
```


### Exposing constants

Constants are aliased by transforming the constant declaration into a
`define()` statement, if it is not one already.

Given the following file with the exposed constant `Acme\FOO`:

```php
<?php

namespace Acme;

const FOO = 'X';
```

The scoped file will look like this:

```php
<?php

namespace Humbug\Acme;

\define('Acme\FOO', 'X');
```

An unqualified usage of a constant listed in `expose-constants` is made fully
qualified. With `'expose-constants' => ['FOO']`, `echo FOO;` in a namespace
becomes `echo \FOO;`. Global constants exposed by `expose-global-constants`
are the exception: their unqualified usages are left as is.

Internal constants, including those listed in `exclude-constants`, are treated
as exposed constants (see [Internal constants](#internal-constants)), but their
unqualified usages are always left as is, even when they are also listed in
`expose-constants`. With `'expose-constants' => ['FOO', 'PHP_EOL']`:

```php
<?php

namespace Acme;

echo FOO, PHP_EOL;
```

becomes:

```php
<?php

namespace Humbug\Acme;

echo \FOO, PHP_EOL;
```

PHP falls back to the global namespace only, so the rule above does not work
for a namespaced constant. When a namespaced constant is listed by its exact
name in `expose-constants` or `exclude-constants`, an unqualified usage of it
in its namespace is made fully qualified. With
`'expose-constants' => ['Acme\VERSION']`:

```php
<?php

namespace Acme;

const VERSION = '1.0';

echo VERSION;
```

becomes:

```php
<?php

namespace Humbug\Acme;

\define('Acme\VERSION', '1.0');

echo \Acme\VERSION;
```

Left unqualified, `VERSION` would refer to `Humbug\Acme\VERSION`, which does
not exist.

This does not apply to a constant matched by a regex or that belongs to an
exposed namespace: see [Unqualified namespaced constants][unqualified-namespaced-constants].

Declaring a constant with `define()` instead of `const` introduces a
difference, since `define()` defines a constant at runtime whereas `const`
defines it at compile time. A more detailed explanation of the differences is
available [here](https://stackoverflow.com/a/3193704/3902761).

Another difference is that `define()` cannot carry attributes. Since PHP 8.5,
a `const` declaration can have attributes, but PHP-Scoper drops them when it
converts the declaration, and logs a warning for each constant concerned. For
example, the following global constant:

```php
<?php

#[\Deprecated]
const OLD = 1;
```

is scoped to:

```php
<?php

namespace Humbug;

\define('OLD', 1);
```

After scoping, using `OLD` no longer emits a deprecation notice, and
`ReflectionConstant::getAttributes()` returns an empty list.

This applies to every constant declared with `define()` in the scoped code:

- the constants listed in `expose-constants`;
- the global constants when [`expose-global-constants`](#exposed-symbols) is
  enabled, which is the default;
- the [internal constants](#internal-constants), including those listed in
  `exclude-constants`.


### Symbols summary

The following table shows how a symbol is scoped depending on the
configuration, using the prefix `Humbug`. Functions behave in the same way as
classes.

| Symbol                                     | Declaration                              | Usages            |
|--------------------------------------------|------------------------------------------|-------------------|
| `Acme\Foo`                                 | `Humbug\Acme\Foo`                        | `Humbug\Acme\Foo` |
| `Acme\Foo`, exposed                        | `Humbug\Acme\Foo`, aliased to `Acme\Foo` | `Humbug\Acme\Foo` |
| `Acme\Foo`, namespace `Acme` excluded      | `Acme\Foo`                               | `Acme\Foo`        |
| `Foo` (global namespace)**                 | `Humbug\Foo`, aliased to `Foo`           | `Humbug\Foo`      |
| `Foo` (global namespace), excluded         | `Humbug\Foo`, aliased to `Foo`           | `Foo`             |
| `Acme\Foo`, excluded*                      | `Humbug\Acme\Foo`                        | `Acme\Foo`        |
| `Acme\Foo`, excluded and exposed*          | `Humbug\Acme\Foo`                        | `Acme\Foo`        |
| `Acme\FOO` (constant), exposed or excluded | `\define('Acme\FOO', …)`                 | `Acme\FOO`        |
| Internal symbol, e.g. `strlen`             | (none), or as an excluded global symbol  | `strlen`          |

*: Broken, since the usages do not point to the declared symbol. See
[Excluded symbols](#excluded-symbols).

**: Assumes `expose-global-classes` (or `expose-global-functions` for
functions) is enabled, which is the default. Otherwise, the symbol is not
aliased.


<br />
<hr />

« [Installation](installation.md#installation) • [Further Reading](further-reading.md#further-reading) »


[box]: https://github.com/box-project/box
[php-scoper-integration]: https://github.com/humbug/box#isolating-the-phar
[PHP-Parser]: https://github.com/nikic/PHP-Parser
[phpstorm-stubs]: https://github.com/JetBrains/phpstorm-stubs
[symfony_finder]: https://symfony.com/doc/current/components/finder.html
[unqualified-namespaced-constants]: limitations.md#unqualified-namespaced-constants
[constant-names-matched-by-a-regex]: limitations.md#constant-names-matched-by-a-regex
