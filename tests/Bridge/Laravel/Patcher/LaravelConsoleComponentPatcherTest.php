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
#[CoversClass(LaravelConsoleComponentPatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelConsoleComponentPatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_namespace_of_the_console_components(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelConsoleComponentPatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = '\\Humbug\\Illuminate\\Console\\View\\Components\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'split package' => [
            'filePath' => 'vendor/illuminate/console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = '\\Humbug\\Illuminate\\Console\\View\\Components\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'escaped separators in a double-quoted string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = "\\Illuminate\\Console\\View\\Components\\".ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = "\\Humbug\\Illuminate\\Console\\View\\Components\\".ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => ['Illuminate'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = '\Illuminate\Console\View\Components\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = '\\Humbug\\Illuminate\\Console\\View\\Components\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = '\\Humbug\\Illuminate\\Console\\View\\Components\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'namespace not found' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $component = Component::class.'\\'.ucfirst($method);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $component = Component::class.'\\'.ucfirst($method);

                PHP,
            'expectedWarnings' => [
                'Could not find the namespace of the console components in "vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php". The Laravel commands may fail with "Console component [...] not found".',
            ],
        ];
    }
}
