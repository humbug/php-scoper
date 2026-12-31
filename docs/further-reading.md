## Further Reading

- [How to deal with unknown third-party symbols](#how-to-deal-with-unknown-third-party-symbols)
- [Autoload aliases](#autoload-aliases)
  - [Class aliases](#class-aliases)
  - [Function aliases](#function-aliases)
- [Laravel support](#laravel-support)
  - [Laravel limitations](#laravel-limitations)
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

The support is best effort: it covers what can be handled at a reasonable
maintenance cost and will never be complete. More may be added over time; for
the rest, use [patchers][patchers].

PHP-Scoper handles the following out of the box:

- Package discovery: the `extra.laravel.providers` and the targets of
  `extra.laravel.aliases` in `vendor/composer/installed.json`.
- Console components.
- Model factories and seeders.
- The framework providers registered before the package providers.
- Queued jobs, the `sync` driver included.
- `once()`.

This was verified by running a scoped application on Laravel 12 and 13. For
Laravel 11, the patched framework code was only compared by source.

You need to:

- Keep `expose-global-functions` enabled (the default). Laravel calls its
  global helpers (`app()`, `value()`, `once()`, etc.) unqualified from namespaced
  code, so they only resolve through the [function aliases] of
  `vendor/scoper-autoload.php`. A Laravel loaded after the scoped one then gets
  the scoped helpers.
- Run `composer dump-autoload` on the output (see [Composer Autoloader]).

#### Laravel limitations

The support is known to be limited. A number of issues can be fixed via custom patchers
and are the user's responsibility to address them. Fixing them within PHP-Scoper is
in theory doable but was rejected as too big of a maintenance burden.

**Blade is not supported.** Templates are scoped as PHP files: a template with
a raw PHP block gets a namespace statement. The PHP emitted by the Blade
compilers and the class references written in templates are not prefixed. As
a result, the following fail: layouts (`@extends`), `@class`, `@style`,
`@props`, `@aware`, `@can`, `@component`, bound component attributes,
`<x-dynamic-component>`, markdown mails and mail notifications. Plain echoes,
control structures, `@include`, class components and helper calls work.

**Global class aliases are not available from scoped PHP code:** the default
ones (`\Str`, `\Route`…), the ones of `config/app.php` and the package ones of
`extra.laravel.aliases`. The reference is prefixed whereas `AliasLoader` knows
the plain name: `Class "Prefix\Str" not found`. Import the real class, e.g.
`use Illuminate\Support\Str;`. The echoes of a template without a raw PHP
block still resolve them, e.g. `{{ Str::upper($name) }}` or
`{{ Hello::greet() }}`.

**Real-time facades are not supported:** `use Facades\App\Services\Greeter;`
fails with `Class "Prefix\Facades\App\Services\Greeter" not found`.
`AliasLoader` matches the unprefixed `Facades\` namespace and its stub imports
the unprefixed `Facade` class. The framework itself does not use real-time
facades, so only application code is affected. Inject the class or write a
regular facade class.

**Closures cannot be used in cached routes.** With `route:cache` (also run by
`optimize`), closure routes and `->missing()` closures fail: the framework
recognises a serialized closure by a hardcoded header holding the unprefixed
class name and its length, e.g.
`O:55:"Laravel\SerializableClosure\UnsignedSerializableClosure`. A closure route
fails with
`Invalid route action: [O:62:"Prefix\Laravel\SerializableClosure\UnsignedSerializableClosure":1:{…}]`
and a `->missing()` closure with `Call to undefined function O:62:"Prefix\…`.
Use controller or invokable classes.

**Class names in strings that are not plain class names** are not prefixed
(see [Dynamic symbols] and [Callables]):

- `'Class@method'`, e.g. `Route::get('/', 'App\Http\Controllers\HomeController@index')`
  or `$app->call('App\Services\Greeter@greet')`: use
  `[HomeController::class, 'index']`;
- validation rules such as `'exists:App\Models\User,id'`: use
  `Rule::exists(User::class)`;
- concatenations, e.g. `'App\\Services\\'.$name`.

**Pre-built `bootstrap/cache` files:** `packages.php`, `services.php` and
`config.php` are prefixed like any PHP file. `events.php` and `routes-v7.php`
hold `'Class@method'` strings, which are not prefixed: generate both from the
scoped build with `event:cache` and `route:cache`. The routes must not use
closures (see above).

**Stored class names are prefixed:** morph types, queue payloads, stored
notifications. Data written by the scoped application cannot be shared with an
unscoped copy of it. For morph types, use `Relation::enforceMorphMap()`.

**Development commands are not supported on a scoped build:** `make:*`
generates classes with a prefixed namespace but unprefixed imports, `tinker`
evaluates unscoped code, `vendor:publish` copies scoped files.

**The root `composer.json` scripts are not prefixed:** `composer dump-autoload`
prints `Class Illuminate\Foundation\ComposerScripts is not autoloadable` and
skips that script.

**`Composer\Autoload\ClassLoader` is prefixed in the code but dumped
unprefixed** (see [Composer runtime classes]). The debug error page and
`Application::inferBasePath()` (`Application::configure()` without a base
path) fail with `Class "Prefix\Composer\Autoload\ClassLoader" not found`.
Exclude it:

```php
<?php declare(strict_types=1);

// scoper.inc.php

return [
    'exclude-classes' => ['Composer\Autoload\ClassLoader'],
];
```


### Symfony Support

The support is best effort: it covers what can be handled at a reasonable
maintenance cost and will never be complete. More may be added over time; for
the rest, use [patchers][patchers].

PHP-Scoper supports the [DependencyInjection][symfony-di] component: the service
configuration files, the dumped container, the services with a parent or an
`_instanceof` condition, and the lazy services.

Every `.yaml`, `.yml` and `.xml` file is scoped as a Symfony configuration
file: the namespaced names (e.g. `App\Foo`) and the namespaces (e.g. `App\`) in
its values, keys and attributes are prefixed, unless they are excluded, internal
or already prefixed. Global class names, comments, serialized objects
(`!php/object`) and files that are not valid UTF-8 are left as is.

The detection is textual: a regex (e.g. `'\d\d'`), a date format (e.g.
`'H\h i\m'`) or a relative Windows path (e.g. `src\Foo.php`) may read like a
namespaced name and be prefixed too, and a name next to an unexpected character
(e.g. `~App\Foo~`) may be missed.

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
patchers receive it.

The following is not handled, use [patchers][patchers] if you need it:

- The Runtime component: `autoload_runtime.php` loads `autoload.php` instead of
  `scoper-autoload.php`.
- The PHP config builders (`Symfony\Config\*Config`) and the generated
  `config/reference.php`.
- The Validator and Translation components.
- The `DebugClassLoader` of the ErrorHandler component.
- The checks on the Composer autoloader class, e.g. to generate the preload file
  of the container: add `Composer\Autoload\ClassLoader` to `exclude-classes`.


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
[symfony-di]: https://symfony.com/doc/current/components/dependency_injection.html
[symfony-php-config]: https://symfony.com/doc/current/service_container.html#explicitly-configuring-services-and-arguments
[patchers]: ./configuration.md#patchers
[php-scoper-excludes]: https://github.com/snicco/php-scoper-excludes
[function aliases]: #function-aliases
[Composer Autoloader]: limitations.md#composer-autoloader
[Composer runtime classes]: limitations.md#composer-runtime-classes
[Dynamic symbols]: limitations.md#dynamic-symbols
[Callables]: limitations.md#callables
