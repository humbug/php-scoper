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

namespace Humbug\PhpScoper\Symbol;

use Humbug\PhpScoper\PhpScoperAssertions;
use PhpParser\Node\Name\FullyQualified;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SymbolRecorder::class)]
final class SymbolRecorderTest extends TestCase
{
    /**
     * @param array<array{FullyQualified, FullyQualified}> $functions
     * @param array<array{FullyQualified, FullyQualified}> $classes
     * @param array<string, FunctionAliasSignature>        $functionSignatures
     * @param list<array{FullyQualified, FullyQualified}>  $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}>  $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>        $expectedRecordedFunctionSignatures
     */
    #[DataProvider('provideRecords')]
    public function test_it_records_functions_and_classes(
        array $functions,
        array $classes,
        array $functionSignatures,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        $symbolRecorder = SymbolRecorder::create($functions, $classes, $functionSignatures);

        self::assertStateIs(
            $symbolRecorder,
            $expectedRecordedFunctions,
            $expectedRecordedClasses,
            $expectedRecordedFunctionSignatures,
            $expectedCount,
        );
    }

    public static function provideRecords(): iterable
    {
        $main = new FullyQualified('PHPUnit\main');
        $scopedMain = new FullyQualified('Scoped\PHPUnit\main');

        $dump = new FullyQualified('dump');
        $scopedDump = new FullyQualified('Scoped\dump');

        $testCase = new FullyQualified('PHPUnit\TestCase');
        $scopedTestCase = new FullyQualified('Scoped\PHPUnit\TestCase');

        $finder = new FullyQualified('Symfony\Component\Finder\Finder');
        $scopedFinder = new FullyQualified('Scoped\Symfony\Component\Finder\Finder');

        $mainSignature = new FunctionAliasSignature(
            returnsByReference: true,
            parameters: [
                new FunctionAliasParameter('a', defaultValue: 'null'),
                new FunctionAliasParameter('b', byReference: true),
            ],
        );

        yield 'empty' => [
            [],
            [],
            [],
            [],
            [],
            [],
            0,
        ];

        yield 'nominal' => [
            [
                [$main, $scopedMain],
                [$dump, $scopedDump],
            ],
            [
                [$testCase, $scopedTestCase],
                [$finder, $scopedFinder],
            ],
            [],
            [
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
                ['dump', 'Scoped\dump'],
            ],
            [
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
                ['Symfony\Component\Finder\Finder', 'Scoped\Symfony\Component\Finder\Finder'],
            ],
            [],
            4,
        ];

        yield 'duplicates' => [
            [
                [$main, $scopedMain],
                [$main, $scopedDump],
            ],
            [
                [$testCase, $scopedTestCase],
                [$testCase, $scopedFinder],
            ],
            [],
            [
                ['PHPUnit\main', 'Scoped\dump'],
            ],
            [
                ['PHPUnit\TestCase', 'Scoped\Symfony\Component\Finder\Finder'],
            ],
            [],
            2,
        ];

        yield 'function signatures' => [
            [
                [$main, $scopedMain],
                [$dump, $scopedDump],
            ],
            [],
            ['PHPUnit\main' => $mainSignature],
            [
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
                ['dump', 'Scoped\dump'],
            ],
            [],
            ['PHPUnit\main' => $mainSignature],
            2,
        ];
    }

    /**
     * @param array<array{FullyQualified, FullyQualified}> $functions
     * @param array<array{FullyQualified, FullyQualified}> $classes
     * @param array<string, FunctionAliasSignature>        $functionSignatures
     */
    #[DataProvider('provideSerializableRecords')]
    public function test_it_can_be_serialized_and_unserialized(
        array $functions,
        array $classes,
        array $functionSignatures,
    ): void {
        $symbolRecorder = SymbolRecorder::create($functions, $classes, $functionSignatures);

        $unserializedSymbolRecorder = SymbolRecorder::unserialize(
            $symbolRecorder->serialize(),
        );

        self::assertEquals($symbolRecorder, $unserializedSymbolRecorder);
    }

    public static function provideSerializableRecords(): iterable
    {
        foreach (self::provideRecords() as $title => [$functions, $classes, $functionSignatures]) {
            yield $title => [$functions, $classes, $functionSignatures];
        }
    }

    /**
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    #[DataProvider('provideSymbolRecorderToMerge')]
    public function test_it_can_merge_two_recorders_together(
        SymbolRecorder $source,
        SymbolRecorder $target,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        $originalSource = clone $source;

        $target->merge($source);

        self::assertEquals($originalSource, $source);

        self::assertStateIs(
            $target,
            $expectedRecordedFunctions,
            $expectedRecordedClasses,
            $expectedRecordedFunctionSignatures,
            $expectedCount,
        );
    }

    public static function provideSymbolRecorderToMerge(): iterable
    {
        $main = new FullyQualified('PHPUnit\main');
        $scopedMain = new FullyQualified('Scoped\PHPUnit\main');

        $dump = new FullyQualified('dump');
        $scopedDump = new FullyQualified('Scoped\dump');

        $testCase = new FullyQualified('PHPUnit\TestCase');
        $scopedTestCase = new FullyQualified('Scoped\PHPUnit\TestCase');

        $finder = new FullyQualified('Symfony\Component\Finder\Finder');
        $scopedFinder = new FullyQualified('Scoped\Symfony\Component\Finder\Finder');

        $byReferenceSignature = new FunctionAliasSignature(
            parameters: [new FunctionAliasParameter('a', byReference: true)],
        );
        $otherByReferenceSignature = new FunctionAliasSignature(
            parameters: [
                new FunctionAliasParameter('a'),
                new FunctionAliasParameter('b', byReference: true),
            ],
        );

        yield 'empty' => [
            new SymbolRecorder(),
            new SymbolRecorder(),
            [],
            [],
            [],
            0,
        ];

        yield 'elements in the source' => [
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            new SymbolRecorder(),
            [
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            ['PHPUnit\main' => $byReferenceSignature],
            2,
        ];

        yield 'elements in the target' => [
            new SymbolRecorder(),
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            [
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            ['PHPUnit\main' => $byReferenceSignature],
            2,
        ];

        yield 'elements on both sides' => [
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolRecorder::create(
                [
                    [$dump, $scopedDump],
                ],
                [
                    [$finder, $scopedFinder],
                ],
                ['dump' => $otherByReferenceSignature],
            ),
            [
                ['dump', 'Scoped\dump'],
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['Symfony\Component\Finder\Finder', 'Scoped\Symfony\Component\Finder\Finder'],
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            [
                'dump' => $otherByReferenceSignature,
                'PHPUnit\main' => $byReferenceSignature,
            ],
            4,
        ];

        yield 'elements on both sides with duplicates entries from the target' => [
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                    [$dump, $scopedDump],
                ],
                [
                    [$testCase, $scopedTestCase],
                    [$finder, $scopedFinder],
                ],
                ['PHPUnit\main' => clone $byReferenceSignature],
            ),
            [
                ['dump', 'Scoped\dump'],
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['Symfony\Component\Finder\Finder', 'Scoped\Symfony\Component\Finder\Finder'],
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            ['PHPUnit\main' => $byReferenceSignature],
            4,
        ];

        yield 'elements on both sides with duplicates entries from the source' => [
            SymbolRecorder::create(
                [
                    [$main, $scopedMain],
                    [$dump, $scopedDump],
                ],
                [
                    [$testCase, $scopedTestCase],
                    [$finder, $scopedFinder],
                ],
                ['dump' => $byReferenceSignature],
            ),
            SymbolRecorder::create(
                [
                    [$dump, $scopedDump],
                ],
                [
                    [$finder, $scopedFinder],
                ],
                ['dump' => clone $byReferenceSignature],
            ),
            [
                ['dump', 'Scoped\dump'],
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['Symfony\Component\Finder\Finder', 'Scoped\Symfony\Component\Finder\Finder'],
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            ['dump' => $byReferenceSignature],
            4,
        ];

        yield 'different signatures of the same function' => [
            SymbolRecorder::create(
                functions: [
                    [$main, $scopedMain],
                ],
                functionSignatures: ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolRecorder::create(
                functions: [
                    [$main, $scopedMain],
                ],
                functionSignatures: ['PHPUnit\main' => $otherByReferenceSignature],
            ),
            [
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [],
            ['PHPUnit\main' => new FunctionAliasSignature()],
            1,
        ];
    }

    /**
     * @param SymbolRecorder[]                            $sources
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    #[DataProvider('provideSymbolRecordersToMerge')]
    public function test_it_can_merge_recorders_together(
        array $sources,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        $symbolRegistry = SymbolRecorder::createFromRegistries($sources);

        self::assertStateIs(
            $symbolRegistry,
            $expectedRecordedFunctions,
            $expectedRecordedClasses,
            $expectedRecordedFunctionSignatures,
            $expectedCount,
        );
    }

    public static function provideSymbolRecordersToMerge(): iterable
    {
        $main = new FullyQualified('PHPUnit\main');
        $scopedMain = new FullyQualified('Scoped\PHPUnit\main');

        $dump = new FullyQualified('dump');
        $scopedDump = new FullyQualified('Scoped\dump');

        $dd = new FullyQualified('dd');
        $scopedDd = new FullyQualified('Scoped\dd');

        $testCase = new FullyQualified('PHPUnit\TestCase');
        $scopedTestCase = new FullyQualified('Scoped\PHPUnit\TestCase');

        $finder = new FullyQualified('Symfony\Component\Finder\Finder');
        $scopedFinder = new FullyQualified('Scoped\Symfony\Component\Finder\Finder');

        $fileSystem = new FullyQualified('Symfony\Component\Filesystem\Filesystem');
        $scopedFileSystem = new FullyQualified('Scoped\Symfony\Component\Filesystem\Filesystem');

        $byReferenceSignature = new FunctionAliasSignature(
            parameters: [new FunctionAliasParameter('a', byReference: true)],
        );

        yield 'empty' => [
            [],
            [],
            [],
            [],
            0,
        ];

        yield 'nominal' => [
            [
                SymbolRecorder::create(
                    [[$main, $scopedMain]],
                    [[$testCase, $scopedTestCase]],
                    ['PHPUnit\main' => $byReferenceSignature],
                ),
                SymbolRecorder::create(
                    [[$dump, $scopedDump]],
                    [[$finder, $scopedFinder]],
                ),
                SymbolRecorder::create(
                    [[$dd, $scopedDd]],
                    [[$fileSystem, $scopedFileSystem]],
                    ['dd' => $byReferenceSignature],
                ),
            ],
            [
                ['dd', 'Scoped\dd'],
                ['dump', 'Scoped\dump'],
                ['PHPUnit\main', 'Scoped\PHPUnit\main'],
            ],
            [
                ['Symfony\Component\Filesystem\Filesystem', 'Scoped\Symfony\Component\Filesystem\Filesystem'],
                ['Symfony\Component\Finder\Finder', 'Scoped\Symfony\Component\Finder\Finder'],
                ['PHPUnit\TestCase', 'Scoped\PHPUnit\TestCase'],
            ],
            [
                'dd' => $byReferenceSignature,
                'PHPUnit\main' => $byReferenceSignature,
            ],
            6,
        ];
    }

    public function test_it_exposes_recorded_classes(): void
    {
        $symbolRecorder = SymbolRecorder::create(
            [[new FullyQualified('foo'), new FullyQualified('Humbug\foo')]],
            [[new FullyQualified('Bar'), new FullyQualified('Humbug\Bar')]],
        );

        self::assertNull($symbolRecorder->getRecordedClass('foo'));
        self::assertNull($symbolRecorder->getRecordedClass('bar'));
        self::assertNull($symbolRecorder->getRecordedClass('Humbug\Bar'));
        self::assertEquals(
            ['Bar', 'Humbug\Bar'],
            $symbolRecorder->getRecordedClass('Bar'),
        );
    }

    /**
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    private static function assertStateIs(
        SymbolRecorder $symbolRecorder,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        PhpScoperAssertions::assertListEqualsCanonicalizing(
            $expectedRecordedFunctions,
            $symbolRecorder->getRecordedFunctions(),
        );
        PhpScoperAssertions::assertListEqualsCanonicalizing(
            $expectedRecordedClasses,
            $symbolRecorder->getRecordedClasses(),
        );
        self::assertEquals(
            $expectedRecordedFunctionSignatures,
            $symbolRecorder->getRecordedFunctionSignatures(),
        );
        self::assertCount($expectedCount, $symbolRecorder);
    }
}
