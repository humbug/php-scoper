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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(LaravelDynamicComponentPatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(PhpStringLiterals::class)]
final class LaravelDynamicComponentPatcherTest extends TestCase
{
    /**
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_removes_what_the_php_scoper_adds_to_the_template_of_the_dynamic_component(
        string $filePath,
        string $prefix,
        string $contents,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create([], [], $logger);

        $actual = (new LaravelDynamicComponentPatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                namespace Humbug\Illuminate\View;

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                {{ props }}
                <x-{{ component }} {{ bindings }} {{ attributes }}>
                {{ slots }}
                {{ defaultSlot }}
                </x-{{ component }}><?php 
                EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug\Illuminate\View;

                $template = <<<'EOF'
                <?php

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                {{ props }}
                <x-{{ component }} {{ bindings }} {{ attributes }}>
                {{ slots }}
                {{ defaultSlot }}
                </x-{{ component }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'split package' => [
            'filePath' => 'vendor/illuminate/view/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}><?php 
                EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'prefix with several namespaces' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug\Scoped',
            'contents' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug\Scoped;

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}><?php 
                EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                \extract($attributes->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'template left as it is by the PHP scoper' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php extract($attributes->all(), EXTR_SKIP); ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}>
                EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php extract($attributes->all(), EXTR_SKIP); ?>
                <x-{{ component }} {{ attributes }}>
                </x-{{ component }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'namespace statement of the file and of another string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                namespace Humbug;

                $stub = '<?php namespace Humbug; class Foo {}';
                $template = '<x-{{ component }} {{ attributes }}/>';

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                $stub = '<?php namespace Humbug; class Foo {}';
                $template = '<x-{{ component }} {{ attributes }}/>';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'no template' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return view('components.dynamic');

                PHP,
            'expected' => <<<'PHP'
                <?php

                return view('components.dynamic');

                PHP,
            'expectedWarnings' => [
                'Could not find the template of the dynamic component in "vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php". The Laravel "<x-dynamic-component>" tag may fail with "Class "Humbug\Humbug\Illuminate\View\AnonymousComponent" not found".',
            ],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                ?>
                <x-{{ component }} {{ attributes }}>
                EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                ?>
                <x-{{ component }} {{ attributes }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];
    }
}
