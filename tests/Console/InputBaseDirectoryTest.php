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

namespace Humbug\PhpScoper\Console;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(InputBaseDirectory::class)]
final class InputBaseDirectoryTest extends TestCase
{
    /**
     * @param non-empty-string|null $configFilePath
     * @param non-empty-string      $workingDirectory
     * @param list<string>          $inputFilePaths
     */
    #[DataProvider('scenarioProvider')]
    public function test_it_finds_the_base_directory_of_the_input_files(
        ?string $configFilePath,
        string $workingDirectory,
        array $inputFilePaths,
        string $expected,
    ): void {
        $actual = InputBaseDirectory::find(
            $configFilePath,
            $workingDirectory,
            $inputFilePaths,
        );

        self::assertSame($expected, $actual);
    }

    public static function scenarioProvider(): iterable
    {
        yield 'no config: files in a subdirectory of the working directory' => [
            'configFilePath' => null,
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project/src/App.php',
                '/project/src/Kernel.php',
            ],
            'expected' => '/project',
        ];

        yield 'no config: files in a deep subdirectory of the working directory' => [
            'configFilePath' => null,
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project/vendor/acme/lib/src/Foo.php',
            ],
            'expected' => '/project',
        ];

        yield 'no config: files in the working directory and its subdirectories' => [
            'configFilePath' => null,
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project/index.php',
                '/project/src/App.php',
            ],
            'expected' => '/project',
        ];

        yield 'no config: no input files' => [
            'configFilePath' => null,
            'workingDirectory' => '/project',
            'inputFilePaths' => [],
            'expected' => '/project',
        ];

        yield 'no config: one file outside the working directory' => [
            'configFilePath' => null,
            'workingDirectory' => '/workspace/project',
            'inputFilePaths' => [
                '/workspace/project/src/App.php',
                '/workspace/other/lib/Other.php',
            ],
            'expected' => '/workspace',
        ];

        yield 'no config: every file outside the working directory' => [
            'configFilePath' => null,
            'workingDirectory' => '/workspace/project',
            'inputFilePaths' => [
                '/workspace/other/lib/Other.php',
                '/workspace/other/lib/Util/Helper.php',
            ],
            'expected' => '/workspace/other/lib',
        ];

        yield 'no config: files in a sibling directory sharing the working directory name as prefix' => [
            'configFilePath' => null,
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project-lib/src/Lib.php',
            ],
            'expected' => '/project-lib/src',
        ];

        yield 'config: files in a subdirectory of the config directory' => [
            'configFilePath' => '/project/scoper.inc.php',
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project/src/App.php',
            ],
            'expected' => '/project',
        ];

        yield 'config: the working directory is ignored' => [
            'configFilePath' => '/project/scoper.inc.php',
            'workingDirectory' => '/project/build',
            'inputFilePaths' => [
                '/project/src/App.php',
            ],
            'expected' => '/project',
        ];

        yield 'config: files outside the config directory' => [
            'configFilePath' => '/project/tools/scoper.inc.php',
            'workingDirectory' => '/project',
            'inputFilePaths' => [
                '/project/src/App.php',
                '/project/vendor/acme/lib/src/Foo.php',
            ],
            'expected' => '/project',
        ];

        yield 'config: config file outside the scoped project' => [
            'configFilePath' => '/shared/scoper.inc.php',
            'workingDirectory' => '/workspace/project',
            'inputFilePaths' => [
                '/workspace/project/src/App.php',
            ],
            'expected' => '/workspace/project/src',
        ];
    }
}
