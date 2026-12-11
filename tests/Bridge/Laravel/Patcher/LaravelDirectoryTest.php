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
#[CoversClass(LaravelDirectory::class)]
final class LaravelDirectoryTest extends TestCase
{
    #[DataProvider('filePathProvider')]
    public function test_it_contains_the_files_of_the_framework_or_of_the_split_package(
        string $filePath,
        bool $expected,
    ): void {
        $directory = new LaravelDirectory('view', 'View', 'Compilers');

        $actual = $directory->contains($filePath);

        self::assertSame($expected, $actual);
    }

    public static function filePathProvider(): iterable
    {
        yield 'framework, relative to the project' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/BladeCompiler.php',
            'expected' => true,
        ];

        yield 'framework, sub-directory' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesClasses.php',
            'expected' => true,
        ];

        yield 'framework, absolute path' => [
            'filePath' => '/path/to/project/vendor/laravel/framework/src/Illuminate/View/Compilers/BladeCompiler.php',
            'expected' => true,
        ];

        yield 'framework, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\laravel\framework\src\Illuminate\View\Compilers\BladeCompiler.php',
            'expected' => true,
        ];

        yield 'framework, relative to its repository' => [
            'filePath' => 'src/Illuminate/View/Compilers/BladeCompiler.php',
            'expected' => true,
        ];

        yield 'split package' => [
            'filePath' => 'vendor/illuminate/view/Compilers/Concerns/CompilesClasses.php',
            'expected' => true,
        ];

        yield 'split package, relative to the vendor directory' => [
            'filePath' => 'illuminate/view/Compilers/BladeCompiler.php',
            'expected' => true,
        ];

        yield 'file next to the directory' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Factory.php',
            'expected' => false,
        ];

        yield 'directory of which the name starts the same' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/CompilersExtra/BladeCompiler.php',
            'expected' => false,
        ];

        yield 'another component' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Mail/Compilers/BladeCompiler.php',
            'expected' => false,
        ];

        yield 'application directory with the same name' => [
            'filePath' => 'app/View/Compilers/BladeCompiler.php',
            'expected' => false,
        ];

        yield 'another package of which the name ends the same' => [
            'filePath' => 'vendor/acme/src/NotIlluminate/View/Compilers/BladeCompiler.php',
            'expected' => false,
        ];
    }
}
