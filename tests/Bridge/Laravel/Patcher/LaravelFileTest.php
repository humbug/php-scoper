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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(LaravelFile::class)]
final class LaravelFileTest extends TestCase
{
    #[DataProvider('splitComponentFilePathProvider')]
    public function test_it_matches_the_file_of_the_framework_or_of_the_split_package(
        string $filePath,
        bool $expected,
    ): void {
        $file = new LaravelFile('console', 'Console', 'View/Components/Factory.php');

        $actual = $file->matches($filePath);

        self::assertSame($expected, $actual);
    }

    public static function splitComponentFilePathProvider(): iterable
    {
        yield 'framework, relative to the project' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'framework, absolute path' => [
            'filePath' => '/path/to/project/vendor/laravel/framework/src/Illuminate/Console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'framework, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\laravel\framework\src\Illuminate\Console\View\Components\Factory.php',
            'expected' => true,
        ];

        yield 'framework, relative to its repository' => [
            'filePath' => 'src/Illuminate/Console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'split package, relative to the vendor directory' => [
            'filePath' => 'illuminate/console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'split package, relative to the project' => [
            'filePath' => 'vendor/illuminate/console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'split package, absolute path' => [
            'filePath' => '/path/to/project/vendor/illuminate/console/View/Components/Factory.php',
            'expected' => true,
        ];

        yield 'split package, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\illuminate\console\View\Components\Factory.php',
            'expected' => true,
        ];

        yield 'application file with the same path within its directory' => [
            'filePath' => 'app/Console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'component directory without the framework directory' => [
            'filePath' => 'Console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'package without the vendor directory' => [
            'filePath' => 'console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'path within the component only' => [
            'filePath' => 'View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'package of another vendor' => [
            'filePath' => 'vendor/acme/console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'vendor name with a prefix' => [
            'filePath' => 'vendor/acmeilluminate/console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'package name with a prefix' => [
            'filePath' => 'vendor/illuminate/legacy-console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'framework directory with a prefix' => [
            'filePath' => 'src/LegacyIlluminate/Console/View/Components/Factory.php',
            'expected' => false,
        ];

        yield 'other file of the component' => [
            'filePath' => 'vendor/illuminate/console/View/Components/Info.php',
            'expected' => false,
        ];
    }

    #[DataProvider('frameworkOnlyFilePathProvider')]
    public function test_it_matches_the_file_of_a_component_without_a_split_package_in_the_framework_only(
        string $filePath,
        bool $expected,
    ): void {
        $file = new LaravelFile(null, 'Foundation', 'AliasLoader.php');

        $actual = $file->matches($filePath);

        self::assertSame($expected, $actual);
    }

    public static function frameworkOnlyFilePathProvider(): iterable
    {
        yield 'framework' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'expected' => true,
        ];

        yield 'package named after the component' => [
            'filePath' => 'vendor/illuminate/foundation/AliasLoader.php',
            'expected' => false,
        ];

        yield 'package without a name' => [
            'filePath' => 'vendor/illuminate//AliasLoader.php',
            'expected' => false,
        ];
    }
}
