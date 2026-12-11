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

namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SymfonyFile::class)]
final class SymfonyFileTest extends TestCase
{
    #[DataProvider('filePathProvider')]
    public function test_it_matches_the_file_of_a_split_package_or_of_the_monorepo(
        string $filePath,
        bool $expected,
    ): void {
        $file = new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Dumper/PhpDumper.php');

        $actual = $file->matches($filePath);

        self::assertSame($expected, $actual);
    }

    public static function filePathProvider(): iterable
    {
        yield 'split package, relative to the vendor directory' => [
            'filePath' => 'symfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => true,
        ];

        yield 'split package, relative to the project' => [
            'filePath' => 'vendor/symfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => true,
        ];

        yield 'split package, absolute path' => [
            'filePath' => '/path/to/project/vendor/symfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => true,
        ];

        yield 'split package, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\symfony\dependency-injection\Dumper\PhpDumper.php',
            'expected' => true,
        ];

        yield 'monorepo, relative to the repository' => [
            'filePath' => 'src/Symfony/Component/DependencyInjection/Dumper/PhpDumper.php',
            'expected' => true,
        ];

        yield 'monorepo, installed as symfony/symfony' => [
            'filePath' => 'vendor/symfony/symfony/src/Symfony/Component/DependencyInjection/Dumper/PhpDumper.php',
            'expected' => true,
        ];

        yield 'monorepo, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\symfony\symfony\src\Symfony\Component\DependencyInjection\Dumper\PhpDumper.php',
            'expected' => true,
        ];

        yield 'package without the vendor directory' => [
            'filePath' => 'dependency-injection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'component directory without the monorepo directory' => [
            'filePath' => 'DependencyInjection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'path within the package only' => [
            'filePath' => 'Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'package of another vendor' => [
            'filePath' => 'vendor/acme/dependency-injection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'package name with a prefix' => [
            'filePath' => 'vendor/symfony/legacy-dependency-injection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'component directory of another vendor' => [
            'filePath' => 'vendor/acme/acme/Component/DependencyInjection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'vendor name with a prefix' => [
            'filePath' => 'vendor/acmesymfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => false,
        ];

        yield 'other file of the package' => [
            'filePath' => 'vendor/symfony/dependency-injection/Dumper/XmlDumper.php',
            'expected' => false,
        ];
    }
}
