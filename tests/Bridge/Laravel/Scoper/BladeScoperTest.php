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

namespace Humbug\PhpScoper\Bridge\Laravel\Scoper;

use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeSymbolReflectorFactory;
use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeTemplatePrefixer;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Scoper\Scoper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(BladeScoper::class)]
#[CoversClass(BladeTemplatePrefixer::class)]
final class BladeScoperTest extends TestCase
{
    private const TEMPLATE = <<<'BLADE'
        <?php $posts = \App\Models\Post::all(); ?>
        <p>{{ \App\Models\User::count() }}</p>

        BLADE;

    #[DataProvider('fileProvider')]
    public function test_it_scopes_the_blade_templates_and_delegates_the_other_files(
        string $filePath,
        string $expected,
    ): void {
        $decoratedScoper = new class implements Scoper {
            public function scope(string $filePath, string $contents): string
            {
                return 'Scoped by the decorated scoper: '.$filePath;
            }
        };

        $scoper = new BladeScoper(
            $decoratedScoper,
            'Humbug',
            BladeSymbolReflectorFactory::create(SymbolsConfiguration::create()),
        );

        $actual = $scoper->scope($filePath, self::TEMPLATE);

        self::assertSame($expected, $actual);
    }

    public static function fileProvider(): iterable
    {
        $scopedTemplate = <<<'BLADE'
            <?php $posts = \Humbug\App\Models\Post::all(); ?>
            <p>{{ \Humbug\App\Models\User::count() }}</p>

            BLADE;

        yield 'application template' => [
            'filePath' => 'resources/views/posts/index.blade.php',
            'expected' => $scopedTemplate,
        ];

        yield 'framework template' => [
            'filePath' => '/path/to/vendor/laravel/framework/src/Illuminate/Mail/resources/views/html/layout.blade.php',
            'expected' => $scopedTemplate,
        ];

        yield 'package template, Windows path' => [
            'filePath' => 'C:\project\vendor\acme\hello\resources\views\hello.blade.php',
            'expected' => $scopedTemplate,
        ];

        yield 'template with an upper-case extension' => [
            'filePath' => 'resources/views/posts/INDEX.BLADE.PHP',
            'expected' => $scopedTemplate,
        ];

        yield 'PHP view' => [
            'filePath' => 'resources/views/posts/index.php',
            'expected' => 'Scoped by the decorated scoper: resources/views/posts/index.php',
        ];

        yield 'PHP file of which the name ends like a template' => [
            'filePath' => 'app/Support/blade.php',
            'expected' => 'Scoped by the decorated scoper: app/Support/blade.php',
        ];

        yield 'file of another type in the views' => [
            'filePath' => 'resources/views/posts/index.blade.html',
            'expected' => 'Scoped by the decorated scoper: resources/views/posts/index.blade.html',
        ];
    }
}
