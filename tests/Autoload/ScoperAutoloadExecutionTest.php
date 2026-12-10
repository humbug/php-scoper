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

namespace Humbug\PhpScoper\Autoload;

use Fidry\FileSystem\FS;
use Humbug\PhpScoper\FileSystemTestCase;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PhpParser\Node\Name\FullyQualified;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use function array_map;
use function implode;
use function sprintf;
use function str_replace;
use function trim;
use const PHP_BINARY;

/**
 * @internal
 */
#[CoversNothing]
#[Group('integration')]
final class ScoperAutoloadExecutionTest extends FileSystemTestCase
{
    /**
     * @param array<string, array{string, string}> $originalFiles           Composer file identifier => [path, contents]
     * @param array<string, array{string, string}> $scopedFiles             Composer file identifier => [path, contents]
     * @param list<string>                         $excludedFileIdentifiers
     * @param list<'original'|'scoped'>            $loadOrder
     */
    #[DataProvider('scenarioProvider')]
    public function test_it_loads_the_composer_files_of_the_scoped_code(
        array $originalFiles,
        array $scopedFiles,
        array $excludedFileIdentifiers,
        SymbolRecorder $symbolRecorder,
        array $loadOrder,
        string $check,
        string $expected,
    ): void {
        self::dumpProject('original', $originalFiles);
        self::dumpProject('scoped', $scopedFiles);
        FS::dumpFile(
            'scoped/vendor/scoper-autoload.php',
            (new ScoperAutoloadGenerator($symbolRecorder, $excludedFileIdentifiers))->dump(),
        );
        self::dumpRunner($loadOrder, $check);

        $actual = $this->executeRunner();

        self::assertSame($expected, $actual);
    }

    public static function scenarioProvider(): iterable
    {
        yield 'scoped code only' => [
            'originalFiles' => [],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Humbug\Acme', 'scoped helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'excludedFileIdentifiers' => ['polyfill'],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['scoped'],
            'check' => <<<'PHP'
                echo \Humbug\Acme\helper(), PHP_EOL;
                echo \polyfilled(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires scoped/functions.php
                Composer requires scoped/polyfill.php
                scoped helper
                polyfilled
                Composer files marked as loaded: polyfill
                TXT,
        ];

        yield 'original code loaded before the scoped code' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', 'Acme', 'original helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Humbug\Acme', 'scoped helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'excludedFileIdentifiers' => ['polyfill'],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Acme\helper(), PHP_EOL;
                echo \Humbug\Acme\helper(), PHP_EOL;
                echo \polyfilled(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/functions.php
                Composer requires original/polyfill.php
                Composer requires scoped/functions.php
                original helper
                scoped helper
                polyfilled
                Composer files marked as loaded: functions, polyfill
                TXT,
        ];

        yield 'original code with different Composer files loaded before the scoped code' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', 'Acme', 'original helper'),
                'other' => self::functionsFile('other.php', 'Other', 'other helper'),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Humbug\Acme', 'scoped helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'excludedFileIdentifiers' => ['polyfill'],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Acme\helper(), PHP_EOL;
                echo \Humbug\Acme\helper(), PHP_EOL;
                echo \Other\helper(), PHP_EOL;
                echo \polyfilled(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/functions.php
                Composer requires original/other.php
                Composer requires scoped/functions.php
                Composer requires scoped/polyfill.php
                original helper
                scoped helper
                other helper
                polyfilled
                Composer files marked as loaded: functions, other, polyfill
                TXT,
        ];

        yield 'original code loaded after the scoped code' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', 'Acme', 'original helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Humbug\Acme', 'scoped helper'),
                'polyfill' => self::polyfillFile(),
            ],
            'excludedFileIdentifiers' => ['polyfill'],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['scoped', 'original'],
            'check' => <<<'PHP'
                echo \Acme\helper(), PHP_EOL;
                echo \Humbug\Acme\helper(), PHP_EOL;
                echo \polyfilled(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires scoped/functions.php
                Composer requires scoped/polyfill.php
                Composer requires original/functions.php
                original helper
                scoped helper
                polyfilled
                Composer files marked as loaded: polyfill, functions
                TXT,
        ];

        yield 'exposed function declared by the original code loaded first' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', namespace: '', returnedValue: 'original helper'),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Humbug', 'scoped helper'),
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => self::createSymbolRecorder(
                functions: [['helper', 'Humbug\helper']],
            ),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \helper(), PHP_EOL;
                echo \Humbug\helper(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/functions.php
                Composer requires scoped/functions.php
                original helper
                scoped helper
                Composer files marked as loaded: functions
                TXT,
        ];

        yield 'function of an excluded namespace declared by the original code loaded first' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', 'Excluded', 'excluded helper'),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Excluded', 'excluded helper'),
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Excluded\helper(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/functions.php
                Composer requires scoped/functions.php
                Fatal error in scoped/functions.php:3
                TXT,
        ];

        yield 'function of an excluded namespace in an excluded file declared by the original code loaded first' => [
            'originalFiles' => [
                'functions' => self::functionsFile('functions.php', 'Excluded', 'excluded helper'),
            ],
            'scopedFiles' => [
                'functions' => self::functionsFile('functions.php', 'Excluded', 'excluded helper'),
            ],
            'excludedFileIdentifiers' => ['functions'],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Excluded\helper(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/functions.php
                excluded helper
                Composer files marked as loaded: functions
                TXT,
        ];

        yield 'exposed global constant declared by the original code loaded first' => [
            'originalFiles' => [
                'constants' => [
                    'constants.php',
                    <<<'PHP'
                        <?php
                        const ACME_VERSION = '1.0';
                        PHP,
                ],
            ],
            'scopedFiles' => [
                'constants' => [
                    'constants.php',
                    <<<'PHP'
                        <?php
                        namespace Humbug;
                        \define('ACME_VERSION', '1.0');
                        function version() { return \ACME_VERSION; }
                        PHP,
                ],
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Humbug\version(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/constants.php
                Composer requires scoped/constants.php
                Warning in scoped/constants.php:3
                1.0
                Composer files marked as loaded: constants
                TXT,
        ];

        yield 'guarded exposed global constant declared by the original code loaded first' => [
            'originalFiles' => [
                'constants' => [
                    'constants.php',
                    <<<'PHP'
                        <?php
                        const ACME_VERSION = '1.0';
                        PHP,
                ],
            ],
            'scopedFiles' => [
                'constants' => [
                    'constants.php',
                    <<<'PHP'
                        <?php
                        namespace Humbug;
                        \defined('ACME_VERSION') || \define('ACME_VERSION', '1.0');
                        function version() { return \ACME_VERSION; }
                        PHP,
                ],
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => new SymbolRecorder(),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \Humbug\version(), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/constants.php
                Composer requires scoped/constants.php
                1.0
                Composer files marked as loaded: constants
                TXT,
        ];

        yield 'exposed class declared by the original code loaded first' => [
            'originalFiles' => [
                'classes' => [
                    'classes.php',
                    <<<'PHP'
                        <?php
                        class Acme {}
                        PHP,
                ],
            ],
            'scopedFiles' => [
                'classes' => [
                    'classes.php',
                    <<<'PHP'
                        <?php
                        namespace Humbug;
                        class Acme {}
                        \class_alias('Humbug\Acme', 'Acme', \false);
                        PHP,
                ],
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => self::createSymbolRecorder(
                classes: [['Acme', 'Humbug\Acme']],
            ),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \get_class(new \Acme()), PHP_EOL;
                echo \get_class(new \Humbug\Acme()), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/classes.php
                Composer requires scoped/classes.php
                Warning in scoped/classes.php:4
                Acme
                Humbug\Acme
                Composer files marked as loaded: classes
                TXT,
        ];

        yield 'guarded exposed class declared by the original code loaded first' => [
            'originalFiles' => [
                'classes' => [
                    'classes.php',
                    <<<'PHP'
                        <?php
                        class Acme {}
                        PHP,
                ],
            ],
            'scopedFiles' => [
                'classes' => [
                    'classes.php',
                    <<<'PHP'
                        <?php
                        namespace Humbug;
                        class Acme {}
                        \class_exists('Acme', \false) || \class_alias('Humbug\Acme', 'Acme', \false);
                        PHP,
                ],
            ],
            'excludedFileIdentifiers' => [],
            'symbolRecorder' => self::createSymbolRecorder(
                classes: [['Acme', 'Humbug\Acme']],
            ),
            'loadOrder' => ['original', 'scoped'],
            'check' => <<<'PHP'
                echo \get_class(new \Acme()), PHP_EOL;
                echo \get_class(new \Humbug\Acme()), PHP_EOL;
                PHP,
            'expected' => <<<'TXT'
                Composer requires original/classes.php
                Composer requires scoped/classes.php
                Acme
                Humbug\Acme
                Composer files marked as loaded: classes
                TXT,
        ];
    }

    /**
     * @return array{string, string}
     */
    private static function functionsFile(string $path, string $namespace, string $returnedValue): array
    {
        return [
            $path,
            sprintf(
                <<<'PHP'
                    <?php
                    namespace %s {
                        function helper() { return '%s'; }
                    }
                    PHP,
                $namespace,
                $returnedValue,
            ),
        ];
    }

    /**
     * @return array{string, string}
     */
    private static function polyfillFile(): array
    {
        return [
            'polyfill.php',
            <<<'PHP'
                <?php
                function polyfilled() { return 'polyfilled'; }
                PHP,
        ];
    }

    /**
     * @param list<array{string, string}> $functions
     * @param list<array{string, string}> $classes
     */
    private static function createSymbolRecorder(
        array $functions = [],
        array $classes = [],
    ): SymbolRecorder {
        $symbolRecorder = new SymbolRecorder();

        foreach ($functions as [$original, $alias]) {
            $symbolRecorder->recordFunction(new FullyQualified($original), new FullyQualified($alias));
        }

        foreach ($classes as [$original, $alias]) {
            $symbolRecorder->recordClass(new FullyQualified($original), new FullyQualified($alias));
        }

        return $symbolRecorder;
    }

    /**
     * @param array<string, array{string, string}> $files
     */
    private static function dumpProject(string $project, array $files): void
    {
        $fileMap = '';

        foreach ($files as $identifier => [$path, $contents]) {
            FS::dumpFile($project.'/'.$path, $contents);

            $fileMap .= sprintf("    '%s' => '%s',\n", $identifier, $path);
        }

        FS::dumpFile(
            $project.'/vendor/autoload.php',
            sprintf(
                <<<'PHP'
                    <?php

                    $files = [
                    %s];

                    foreach ($files as $fileIdentifier => $file) {
                        if (empty($GLOBALS['__composer_autoload_files'][$fileIdentifier])) {
                            $GLOBALS['__composer_autoload_files'][$fileIdentifier] = true;

                            echo 'Composer requires %s/'.$file.PHP_EOL;

                            require __DIR__.'/../'.$file;
                        }
                    }

                    return '%s loader';

                    PHP,
                $fileMap,
                $project,
                $project,
            ),
        );
    }

    /**
     * @param list<'original'|'scoped'> $loadOrder
     */
    private static function dumpRunner(array $loadOrder, string $check): void
    {
        $requireStatements = array_map(
            static fn (string $project) => 'original' === $project
                ? "require __DIR__.'/original/vendor/autoload.php';"
                : "require __DIR__.'/scoped/vendor/scoper-autoload.php';",
            $loadOrder,
        );

        FS::dumpFile(
            'run.php',
            sprintf(
                <<<'PHP'
                    <?php

                    set_error_handler(static function (int $type, string $message, string $file, int $line): bool {
                        echo (E_WARNING === $type ? 'Warning' : 'Error '.$type).' in '.$file.':'.$line.PHP_EOL;

                        return true;
                    });

                    register_shutdown_function(static function (): void {
                        $error = error_get_last();

                        if (null !== $error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                            echo 'Fatal error in '.$error['file'].':'.$error['line'].PHP_EOL;
                        }
                    });

                    %s

                    %s

                    echo 'Composer files marked as loaded: '.implode(', ', array_keys($GLOBALS['__composer_autoload_files'] ?? [])).PHP_EOL;

                    PHP,
                implode("\n", $requireStatements),
                $check,
            ),
        );
    }

    private function executeRunner(): string
    {
        $process = new Process(
            [
                PHP_BINARY,
                '-n',
                '-d', 'display_errors=0',
                '-d', 'log_errors=0',
                '-d', 'error_reporting=-1',
                'run.php',
            ],
            $this->tmp,
        );
        $process->run();

        return trim(
            str_replace(
                $this->tmp.'/',
                '',
                $process->getOutput().$process->getErrorOutput(),
            ),
        );
    }
}
