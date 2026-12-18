<?php

declare(strict_types=1);

/*
 * This file is part of the humbug/php-scoper package.
 *
 * Copyright (c) 2017 Théo FIDRY <theo.fidry@gmail.com>,
 *                    Pádraic Brady <padraic.brady@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// Compiles Blade templates with the Blade compiler of a Laravel installation.
//
// Usage: php compile-blade-templates.php <vendor/autoload.php> < templates.json
//
// Reads a JSON object of templates by name and writes a JSON object of compiled
// templates by name. Fails if a template cannot be compiled or is compiled to
// invalid PHP code.

use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

require $argv[1];

$container = new Container();
Container::setInstance($container);

$filesystem = new Filesystem();
$viewFactory = new Factory(
    new EngineResolver(),
    new FileViewFinder($filesystem, []),
    new Dispatcher($container),
);
$frameworkDir = dirname($argv[1]).'/laravel/framework/src/Illuminate';
$viewFactory->addNamespace('mail', $frameworkDir.'/Mail/resources/views/html');
$viewFactory->addNamespace('notifications', $frameworkDir.'/Notifications/resources/views');
$viewFactory->addNamespace('pagination', $frameworkDir.'/Pagination/resources/views');
$viewFactory->addNamespace('laravel-exceptions-renderer', $frameworkDir.'/Foundation/resources/exceptions/renderer');

$container->instance(ViewFactory::class, $viewFactory);
$container->instance(
    Application::class,
    new class {
        public function getNamespace(): string
        {
            return 'App\\';
        }
    },
);

$templates = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$results = [];

foreach ($templates as $name => $template) {
    $compiler = new BladeCompiler($filesystem, sys_get_temp_dir());

    try {
        try {
            $compiledTemplate = $compiler->compileString($template);
        } catch (InvalidArgumentException) {
            $compiledTemplate = $compiler->withoutComponentTags()->compileString($template);
        }

        token_get_all($compiledTemplate, TOKEN_PARSE);
    } catch (Throwable $throwable) {
        fwrite(STDERR, $name.': '.$throwable::class.': '.$throwable->getMessage().PHP_EOL);

        exit(1);
    }

    $results[$name] = $compiledTemplate;
}

echo json_encode($results, JSON_THROW_ON_ERROR);
