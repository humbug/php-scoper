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
#[CoversClass(LaravelProviderPartitionPatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelProviderPartitionPatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_namespace_of_the_framework_service_providers(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelProviderPartitionPatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers = (new Collection($this->make('config')->get('app.providers')))
                    ->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers = (new Collection($this->make('config')->get('app.providers')))
                    ->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'double-quoted string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers = Collection::make($this->make('config')->get('app.providers'))
                    ->partition(fn ($provider) => str_starts_with($provider, "Illuminate\\"));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers = Collection::make($this->make('config')->get('app.providers'))
                    ->partition(fn ($provider) => str_starts_with($provider, "Humbug\\Illuminate\\"));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'other strings of the file' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Illuminate\\';
                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Illuminate\\';
                $providers->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'file with the path of a split package, which the component does not have' => [
            'filePath' => 'vendor/illuminate/foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => ['Illuminate'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded sub-namespace: the namespace of the string is not excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Illuminate\\'));

                PHP,
            'excludedNamespaces' => ['Illuminate\Foundation'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'partition not found' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/Application.php',
            'contents' => <<<'PHP'
                <?php

                $providers = $this->make('config')->get('app.providers');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $providers = $this->make('config')->get('app.providers');

                PHP,
            'expectedWarnings' => [
                'Could not find how the framework service providers are told from the package ones in "vendor/laravel/framework/src/Illuminate/Foundation/Application.php". The Laravel package providers may be registered before the framework providers.',
            ],
        ];
    }
}
