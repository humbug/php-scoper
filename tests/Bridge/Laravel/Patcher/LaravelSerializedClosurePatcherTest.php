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
#[CoversClass(LaravelSerializedClosurePatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelSerializedClosurePatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_updates_the_headers_of_the_serialized_closures(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelSerializedClosurePatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Route of Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return is_string($this->action['uses']) && Str::startsWith($this->action['uses'], [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return is_string($this->action['uses']) && Str::startsWith($this->action['uses'], [
                    'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'RouteAction of Laravel 12 and 13 in the split package' => [
            'filePath' => 'vendor/illuminate/routing/RouteAction.php',
            'contents' => <<<'PHP'
                <?php

                return is_string($action) && Str::startsWith($action, [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]) !== false;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return is_string($action) && Str::startsWith($action, [
                    'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]) !== false;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'separators not escaped' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], 'O:47:"Laravel\SerializableClosure\SerializableClosure');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], 'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($action, 'O:47:"Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($action, 'O:47:"Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'other file of the component' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Router.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($action, 'O:47:"Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($action, 'O:47:"Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'one of the two classes excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => ['Laravel\SerializableClosure\SerializableClosure'],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'classes of an excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'excludedNamespaces' => ['Laravel\SerializableClosure'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:47:"Laravel\\SerializableClosure\\SerializableClosure',
                    'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], [
                    'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                ]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'class prefixed without its length: the length follows the class name' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/Route.php',
            'contents' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], 'O:47:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return Str::startsWith($this->action['uses'], 'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'header not found' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Routing/RouteAction.php',
            'contents' => <<<'PHP'
                <?php

                return $action instanceof SerializableClosure;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return $action instanceof SerializableClosure;

                PHP,
            'expectedWarnings' => [
                'Could not find the header of a serialized closure in "vendor/laravel/framework/src/Illuminate/Routing/RouteAction.php". The closures of the Laravel routes may not be loaded from the route cache.',
            ],
        ];
    }
}
