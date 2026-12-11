## Further Reading

- [How to deal with unknown third-party symbols](#how-to-deal-with-unknown-third-party-symbols)
- [Autoload aliases](#autoload-aliases)
  - [Class aliases](#class-aliases)
  - [Function aliases](#function-aliases)
- [Laravel support](#laravel-support)
- [Symfony support](#symfony-support)
- [WordPress support](#wordpress-support)


### How to deal with unknown third-party symbols

Consider the following code:

```php
<?php

namespace Acme;

use function wp_list_users;

foreach (wp_list_users() as $user) {
    // ...
}
```

It is scoped as follows:

```php
<?php

namespace ScopingPrefix\Acme;

use function ScopingPrefix\wp_list_users;

foreach (wp_list_users() as $user) {
    // ...
}
```

However, this is a problem if neither your code nor your vendor dependencies
ever declare `wp_list_users`.

There are two ways to address this:

- excluding the symbol (recommended)
- exposing the symbol (fragile)

**Excluding** the symbol (see [excluded-symbols]) marks it as "internal", as if it
came from PHP itself or from a PHP extension. This is the most appropriate
solution.

**Exposing** the symbol _may_ work but is more fragile: exposing a symbol
registers an alias (see [exposed-symbols]), which means the function _must_ be
declared somewhere in your codebase.


### Autoload aliases

#### Class aliases

When [exposing a class], an alias is registered.

While `vendor/scoper-autoload.php` exposes the classes, it also registers them
to an autoloader. This way, an exposed class can be used before it is aliased,
for example when it is the parent class or an interface of another exposed
class. The autoloader is unregistered once all the classes are exposed.

#### Function aliases

When [exposing a function], or when a globally declared [excluded-function] is
found (see [#706]), an alias is registered.

The alias is a function declared under the original name that calls the
prefixed function. It collects the arguments in a variadic parameter, so that
named arguments are passed on too:

```php
if (!function_exists('dump')) {
    function dump(...$args) {
        return \Humbug\dump(...$args);
    }
}
```

A variadic parameter receives its arguments by value. So for a function with
by-reference parameters, the alias also declares the parameters up to the last
by-reference one, with their default values. For
`function increment(int &$counter, int $step = 1)`, the alias is:

```php
if (!function_exists('increment')) {
    function increment(&$counter, ...$args) {
        return \Humbug\increment($counter, ...$args);
    }
}
```

A function that returns by reference gets an alias that returns by reference
too.

The alias does not pass references on, and only has the variadic parameter,
when:

- the function is declared more than once with different parameters, for
  example a polyfill declared once for each PHP version;
- a parameter it would declare has a default value whose meaning depends on
  where it is written, such as a constant `FOO` that is not one of PHP's own,
  a class constant `Foo::BAR` or `__DIR__`. Literals such as `1` or `'foo'`,
  `null`, `true`, `false`, arrays of those and PHP's own constants such as
  `PHP_EOL` are copied. PHP-Scoper logs a warning that names the function and
  the parameter.


### Laravel support

PHP-Scoper supports Laravel largely out of the box. The one exception is views,
which are not supported. However, this can be addressed manually with little
effort:

```php
<?php declare(strict_types=1);

// scoper.inc.php

/** @var Symfony\Component\Finder\Finder $finder */
$finder = Isolated\Symfony\Component\Finder\Finder::class;

$consoleViewFiles = array_map(
    static fn (SplFileInfo $fileInfo) => $fileInfo->getPathname(),
    iterator_to_array(
        $finder::create()
            ->in('vendor/laravel/framework/src/Illuminate/Console/resources/views')
            ->files(),
        false,
    ),
);

return [
    'exclude-files' => [
        ...$consoleViewFiles,
    ],
    'patchers' => [
        static function (string $filePath, string $prefix, string $contents): string {
            if (!str_ends_with($filePath, 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php')) {
                return $contents;
            }

            return str_replace(
                '$component = \'\\\\Illuminate\\\\Console\\\\View\\\\Components\\\\\' . ucfirst($method);',
                '$component = \'\\\\'.$prefix.'\\\\Illuminate\\\\Console\\\\View\\\\Components\\\\\' . ucfirst($method);',
                $contents,
            );
        },
    ],
];
```


### Symfony Support

Every `.yaml`, `.yml` and `.xml` file is scoped as a Symfony configuration
file: a namespaced class name or a namespace (e.g. `App\` or `App\Foo`) found
in a value, a key or an attribute is prefixed, unless it is excluded, internal
or already prefixed, like a class name in a PHP string. An exposed constant
listed by name is left as is. Global class names, comments, regexes, serialized
objects (`!php/object`), Windows paths (e.g. `C:\Program Files\App`) and names
followed by a file extension (e.g. `src\Foo.php`) are left as is. A string
inside an expression (e.g. `'@=service("App\\Foo")'`) is read with its
backslashes escaped. A file that is not valid UTF-8 is read byte by byte.

When using [PHP configuration][symfony-php-config] files for your services, some
elements may not be prefixed correctly because they are strings. For example
(taken from the Symfony documentation):

```php
<?php // config/services.php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return function(ContainerConfigurator $container): void {
    // default configuration for services in *this* file
    $services = $container->services()
        ->defaults()
            ->autowire()      // Automatically injects dependencies in your services.
            ->autoconfigure() // Automatically registers your services as commands, event subscribers, etc.
    ;

    // makes classes in src/ available to be used as services
    // this creates a service per class whose id is the fully-qualified class name
    $services->load('App\\', '../src/')
        ->exclude('../src/{DependencyInjection,Entity,Kernel.php}');

    // order is important in this file because service definitions
    // always *replace* previous ones; add your own service configuration below
};
```

The string `'App\\'` passed to `$services->load()` is not transformed into
`'Prefix\\App\\'`. To address this, you need to use [patchers]. PHP-Scoper
provides a patcher intended to handle such cases:

```php
<?php // scoper.inc.php

$symfonyPatcher = (require __DIR__.'/vendor/humbug/php-scoper/res/create-symfony-php-services-patcher.php')(__DIR__.'/config/services.php');

return [
    'patchers' => [$symfonyPatcher],
    // ...
];
```

The path argument is the absolute path of the file (or a list of them), as
patchers receive it. The namespace can be given in single or double quotes, and
as a named argument.

PHP-Scoper also patches the Symfony code that generates PHP code or that
derives values from the Symfony class names, e.g. the dumped container, the
lazy service proxies, the config builders and the parent services. The
`autoload_runtime.php` file of the [Symfony Runtime][symfony-runtime] component
loads `scoper-autoload.php` when it exists. The default runtime class
`Symfony\Component\Runtime\SymfonyRuntime` is prefixed: if you set
`APP_RUNTIME` yourself, use the prefixed class name.

Known limitations:

- Symfony checks the class of the Composer autoloader, `Composer\Autoload\ClassLoader`,
  which Composer dumps unprefixed. Since the class name is prefixed in the Symfony
  code, the preload file of the container (`*.preload.php`) is not generated,
  and the cache warmer of the annotated classes and the enhancer of the "class
  not found" errors skip the autoloader. To fix it, exclude the class:

  ```php
  return [
      'exclude-classes' => [
          'Composer\Autoload\ClassLoader',
      ],
      // ...
  ];
  ```

- The `DebugClassLoader` of the ErrorHandler component reports deprecations
  only across vendors, which it reads from the class names. All the scoped
  classes share the prefix, so deprecations between them may not be reported.


### WordPress Support

When writing a WordPress plugin, you need to [exclude WordPress' symbols](#excluded-symbols).
To simplify this, [Snicco] created [php-scoper-excludes], a third-party CLI tool
that generates PHP-Scoper-compatible symbol lists for any PHP codebase.

#### Example for WordPress Core

```shell
composer require sniccowp/php-scoper-wordpress-excludes
```

```php
<?php declare(strict_types=1);

// scoper.inc.php

function getWpExcludedSymbols(string $fileName): array
{
    $filePath = __DIR__.'/vendor/sniccowp/php-scoper-wordpress-excludes/generated/'.$fileName;

    return json_decode(
        file_get_contents($filePath),
        true,
    );
}

$wpConstants = getWpExcludedSymbols('exclude-wordpress-constants.json');
$wpClasses = getWpExcludedSymbols('exclude-wordpress-classes.json');
$wpFunctions = getWpExcludedSymbols('exclude-wordpress-functions.json');


return [
  'exclude-constants' => $wpConstants,
  'exclude-classes' => $wpClasses,
  'exclude-functions' => $wpFunctions,
  // ...
];
```


<br />
<hr />

« [Configuration](configuration.md#configuration) • [Limitations](limitations.md#limitations) »

[excluded-function]: configuration.md#excluded-symbols
[excluded-symbols]: configuration.md#excluded-symbols
[excluding a function]: configuration.md#excluded-symbols
[exposed-symbols]: configuration.md#exposed-symbols
[exposing a class]: configuration.md#exposing-classes
[exposing a function]: configuration.md#exposing-functions
[#706]: https://github.com/humbug/php-scoper/pull/706
[Snicco]: https://github.com/snicco
[symfony-php-config]: https://symfony.com/doc/current/service_container.html#explicitly-configuring-services-and-arguments
[symfony-runtime]: https://symfony.com/doc/current/components/runtime.html
[patchers]: ./configuration.md#patchers
[php-scoper-excludes]: https://github.com/snicco/php-scoper-excludes
