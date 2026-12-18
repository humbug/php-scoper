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
#[CoversClass(LaravelDatabaseNamespacePatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelDatabaseNamespacePatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_namespaces_of_the_factories_the_models_and_the_seeders(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelDatabaseNamespacePatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Factory of Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                abstract class Factory
                {
                    public static $namespace = 'Database\\Factories\\';

                    protected static function appNamespace()
                    {
                        try {
                            return Container::getInstance()
                                ->make(Application::class)
                                ->getNamespace();
                        } catch (Throwable) {
                            return 'App\\';
                        }
                    }

                    public static function flushState()
                    {
                        static::$namespace = 'Database\\Factories\\';
                    }
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                abstract class Factory
                {
                    public static $namespace = 'Humbug\\Database\\Factories\\';

                    protected static function appNamespace()
                    {
                        try {
                            return Container::getInstance()
                                ->make(Application::class)
                                ->getNamespace();
                        } catch (Throwable) {
                            return 'Humbug\\App\\';
                        }
                    }

                    public static function flushState()
                    {
                        static::$namespace = 'Humbug\\Database\\Factories\\';
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory in the split package' => [
            'filePath' => 'vendor/illuminate/database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';

                return 'Humbug\\App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory with the application namespace in another string than the returned one' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';
                $modelName = Str::after($modelName, 'App\\');

                return 'App\\';

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';
                $modelName = Str::after($modelName, 'App\\');

                return 'Humbug\\App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application factory named like the file of the framework' => [
            'filePath' => 'database/factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory with the factory namespace excluded by its parent namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'excludedNamespaces' => ['Database'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'Humbug\\App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory with the application namespace excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'excludedNamespaces' => ['App'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';

                return 'App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory with a sub-namespace of the application excluded: the namespace of the string is not excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Database\\Factories\\';

                return 'App\\';

                PHP,
            'excludedNamespaces' => ['App\Models'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';

                return 'Humbug\\App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';

                return 'Humbug\\App\\';

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = 'Humbug\\Database\\Factories\\';

                return 'Humbug\\App\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Factory without the namespaces' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php',
            'contents' => <<<'PHP'
                <?php

                $namespace = self::FACTORY_NAMESPACE;

                return self::APP_NAMESPACE;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $namespace = self::FACTORY_NAMESPACE;

                return self::APP_NAMESPACE;

                PHP,
            'expectedWarnings' => [
                'Could not find the namespace of the factories in "vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php". The Eloquent factories may not be found from their models.',
                'Could not find the default namespace of the application in "vendor/laravel/framework/src/Illuminate/Database/Eloquent/Factories/Factory.php". The Eloquent models may not be found from their factories.',
            ],
        ];

        yield 'SeedCommand of Laravel 12, scoped' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                if (! str_contains($class, '\\')) {
                    $class = 'Database\\Seeders\\'.$class;
                }

                if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    ! class_exists($class)) {
                    $class = 'DatabaseSeeder';
                }

                return [
                    ['class', null, InputOption::VALUE_OPTIONAL, 'The class name of the root seeder', 'Humbug\Database\Seeders\DatabaseSeeder'],
                ];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                if (! str_contains($class, '\\')) {
                    $class = 'Humbug\\Database\\Seeders\\'.$class;
                }

                if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    ! class_exists($class)) {
                    $class = 'DatabaseSeeder';
                }

                return [
                    ['class', null, InputOption::VALUE_OPTIONAL, 'The class name of the root seeder', 'Humbug\Database\Seeders\DatabaseSeeder'],
                ];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand of Laravel 13, scoped' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $signature = 'db:seed
                                {class? : The class name of the root seeder}
                                {--class=Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}
                                {--database= : The database connection to seed}';

                $shouldReportProgress = ! in_array($requestedClass, [
                    'Database\\Seeders\\DatabaseSeeder', 'DatabaseSeeder',
                ]);

                if (! str_contains($class, '\\')) {
                    $class = 'Database\\Seeders\\'.$class;
                }

                if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    ! class_exists($class)) {
                    $class = 'DatabaseSeeder';
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $signature = 'db:seed
                                {class? : The class name of the root seeder}
                                {--class=Humbug\\Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}
                                {--database= : The database connection to seed}';

                $shouldReportProgress = ! in_array($requestedClass, [
                    'Humbug\\Database\\Seeders\\DatabaseSeeder', 'DatabaseSeeder',
                ]);

                if (! str_contains($class, '\\')) {
                    $class = 'Humbug\\Database\\Seeders\\'.$class;
                }

                if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    ! class_exists($class)) {
                    $class = 'DatabaseSeeder';
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand in the split package' => [
            'filePath' => 'vendor/illuminate/database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $class = 'Humbug\\Database\\Seeders\\'.$class;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application command named like the file of the framework' => [
            'filePath' => 'app/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand with the seeder namespace excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'excludedNamespaces' => ['Database\Seeders'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand with the default seeder excluded' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Database\\Seeders\\'.$class;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => ['Database\Seeders\DatabaseSeeder'],
            'expected' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Humbug\\Database\\Seeders\\'.$class;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Humbug\\Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Humbug\\Database\\Seeders\\'.$class;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $signature = 'db:seed {--class=Humbug\\Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}';

                $class = 'Humbug\\Database\\Seeders\\'.$class;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SeedCommand without the namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php',
            'contents' => <<<'PHP'
                <?php

                $class = self::SEEDER_NAMESPACE.$class;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $class = self::SEEDER_NAMESPACE.$class;

                PHP,
            'expectedWarnings' => [
                'Could not find the namespace of the seeders in "vendor/laravel/framework/src/Illuminate/Database/Console/Seeds/SeedCommand.php". The Laravel command "db:seed" may not find the seeders.',
            ],
        ];
    }
}
