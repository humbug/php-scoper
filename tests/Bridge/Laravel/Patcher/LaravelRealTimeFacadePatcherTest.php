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
#[CoversClass(LaravelRealTimeFacadePatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelRealTimeFacadePatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_makes_the_real_time_facades_use_the_prefixed_classes(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelRealTimeFacadePatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'AliasLoader of Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    protected static $facadeNamespace = 'Facades\\';

                    protected function formatFacadeStub($alias, $stub)
                    {
                        $replacements = [
                            str_replace('/', '\\', dirname(str_replace('\\', '/', $alias))),
                            class_basename($alias),
                            substr($alias, strlen(static::$facadeNamespace)),
                        ];
                    }
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    protected static $facadeNamespace = 'Humbug\\Facades\\';

                    protected function formatFacadeStub($alias, $stub)
                    {
                        $replacements = [
                            str_replace('/', '\\', dirname(str_replace('\\', '/', $alias))),
                            class_basename($alias),
                            (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(substr($alias, strlen(static::$facadeNamespace))),
                        ];
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'AliasLoader with fully qualified function calls' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                $facadeNamespace = "Facades\\";
                $target = \substr($alias, \strlen(static::$facadeNamespace));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $facadeNamespace = "Humbug\\Facades\\";
                $target = (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(\substr($alias, \strlen(static::$facadeNamespace)));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file named like the AliasLoader' => [
            'filePath' => 'app/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                $facadeNamespace = 'Facades\\';
                $target = substr($alias, strlen(static::$facadeNamespace));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $facadeNamespace = 'Facades\\';
                $target = substr($alias, strlen(static::$facadeNamespace));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'AliasLoader with the facade namespace excluded: the facades may still target prefixed classes' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                $facadeNamespace = 'Facades\\';
                $target = substr($alias, strlen(static::$facadeNamespace));

                PHP,
            'excludedNamespaces' => ['Facades'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $facadeNamespace = 'Facades\\';
                $target = (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(substr($alias, strlen(static::$facadeNamespace)));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'AliasLoader already patched' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                $facadeNamespace = 'Humbug\\Facades\\';
                $target = (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(substr($alias, strlen(static::$facadeNamespace)));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $facadeNamespace = 'Humbug\\Facades\\';
                $target = (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(substr($alias, strlen(static::$facadeNamespace)));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'AliasLoader without real-time facades' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    protected $aliases;
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    protected $aliases;
                }

                PHP,
            'expectedWarnings' => [
                'Could not find the namespace of the real-time facades in "vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php". The Laravel real-time facades may not be found.',
                'Could not find where the class of a real-time facade is read from its name in "vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php". The Laravel real-time facades may not find their class.',
            ],
        ];

        yield 'facade stub of Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                namespace DummyNamespace;

                use Illuminate\Support\Facades\Facade;

                /**
                 * @mixin \DummyTarget
                 */
                class DummyClass extends Facade
                {
                    protected static function getFacadeAccessor(): string
                    {
                        return 'DummyTarget';
                    }
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                namespace DummyNamespace;

                use Humbug\Illuminate\Support\Facades\Facade;

                /**
                 * @mixin \DummyTarget
                 */
                class DummyClass extends Facade
                {
                    protected static function getFacadeAccessor(): string
                    {
                        return 'DummyTarget';
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application stub named like the facade stub' => [
            'filePath' => 'stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'facade stub with the facade class excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => ['Illuminate\Support\Facades\Facade'],
            'expected' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'facade stub with the facade class in an excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'excludedNamespaces' => ['Illuminate'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                use Illuminate\Support\Facades\Facade;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'facade stub already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                use Humbug\Illuminate\Support\Facades\Facade;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                use Humbug\Illuminate\Support\Facades\Facade;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'facade stub without the import' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub',
            'contents' => <<<'PHP'
                <?php

                class DummyClass extends \Illuminate\Support\Facades\Facade
                {
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                class DummyClass extends \Illuminate\Support\Facades\Facade
                {
                }

                PHP,
            'expectedWarnings' => [
                'Could not find the import of the facade class in "vendor/laravel/framework/src/Illuminate/Foundation/stubs/facade.stub". The Laravel real-time facades may not be loaded.',
            ],
        ];
    }
}
