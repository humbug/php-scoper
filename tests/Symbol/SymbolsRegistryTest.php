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
#[CoversClass(SymbolsRegistry::class)]
final class SymbolsRegistryTest extends TestCase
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
        $registry = SymbolsRegistry::create($functions, $classes, $functionSignatures);

        self::assertStateIs(
            $registry,
            $expectedRecordedFunctions,
            $expectedRecordedClasses,
            $expectedRecordedFunctionSignatures,
            $expectedCount,
        );
    }

    /**
     * @param array<array{FullyQualified, FullyQualified}> $functions
     * @param array<array{FullyQualified, FullyQualified}> $classes
     * @param array<string, FunctionAliasSignature>        $functionSignatures
     */
    #[DataProvider('provideRecords')]
    public function test_it_can_be_serialized_and_unserialized(
        array $functions,
        array $classes,
        array $functionSignatures,
    ): void {
        $registry = SymbolsRegistry::create($functions, $classes, $functionSignatures);

        $unserializedRegistry = SymbolsRegistry::unserialize(
            $registry->serialize(),
        );

        self::assertEquals($registry, $unserializedRegistry);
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
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    #[DataProvider('provideRegistryToMerge')]
    public function test_it_can_merge_two_registries_together(
        SymbolsRegistry $source,
        SymbolsRegistry $target,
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

    public static function provideRegistryToMerge(): iterable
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
            new SymbolsRegistry(),
            new SymbolsRegistry(),
            [],
            [],
            [],
            0,
        ];

        yield 'elements in the source' => [
            SymbolsRegistry::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            new SymbolsRegistry(),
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
            new SymbolsRegistry(),
            SymbolsRegistry::create(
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
            SymbolsRegistry::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolsRegistry::create(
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
            SymbolsRegistry::create(
                [
                    [$main, $scopedMain],
                ],
                [
                    [$testCase, $scopedTestCase],
                ],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolsRegistry::create(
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
            SymbolsRegistry::create(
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
            SymbolsRegistry::create(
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
            SymbolsRegistry::create(
                [
                    [$main, $scopedMain],
                ],
                [],
                ['PHPUnit\main' => $byReferenceSignature],
            ),
            SymbolsRegistry::create(
                [
                    [$main, $scopedMain],
                ],
                [],
                ['PHPUnit\main' => $otherByReferenceSignature],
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
     * @param SymbolsRegistry[]                           $sources
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    #[DataProvider('provideRegistriesToMerge')]
    public function test_it_can_merge_registries_together(
        array $sources,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        $symbolRegistry = SymbolsRegistry::createFromRegistries($sources);

        self::assertStateIs(
            $symbolRegistry,
            $expectedRecordedFunctions,
            $expectedRecordedClasses,
            $expectedRecordedFunctionSignatures,
            $expectedCount,
        );
    }

    public static function provideRegistriesToMerge(): iterable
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
                SymbolsRegistry::create(
                    [[$main, $scopedMain]],
                    [[$testCase, $scopedTestCase]],
                    ['PHPUnit\main' => $byReferenceSignature],
                ),
                SymbolsRegistry::create(
                    [[$dump, $scopedDump]],
                    [[$finder, $scopedFinder]],
                ),
                SymbolsRegistry::create(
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
        $registry = SymbolsRegistry::create(
            [[new FullyQualified('foo'), new FullyQualified('Humbug\foo')]],
            [[new FullyQualified('Bar'), new FullyQualified('Humbug\Bar')]],
        );

        self::assertNull($registry->getRecordedClass('foo'));
        self::assertNull($registry->getRecordedClass('bar'));
        self::assertNull($registry->getRecordedClass('Humbug\Bar'));
        self::assertEquals(
            ['Bar', 'Humbug\Bar'],
            $registry->getRecordedClass('Bar'),
        );
    }

    /**
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedFunctions
     * @param list<array{FullyQualified, FullyQualified}> $expectedRecordedClasses
     * @param array<string, FunctionAliasSignature>       $expectedRecordedFunctionSignatures
     */
    private static function assertStateIs(
        SymbolsRegistry $symbolsRegistry,
        array $expectedRecordedFunctions,
        array $expectedRecordedClasses,
        array $expectedRecordedFunctionSignatures,
        int $expectedCount,
    ): void {
        PhpScoperAssertions::assertListEqualsCanonicalizing(
            $expectedRecordedFunctions,
            $symbolsRegistry->getRecordedFunctions(),
        );
        PhpScoperAssertions::assertListEqualsCanonicalizing(
            $expectedRecordedClasses,
            $symbolsRegistry->getRecordedClasses(),
        );
        self::assertEquals(
            $expectedRecordedFunctionSignatures,
            $symbolsRegistry->getRecordedFunctionSignatures(),
        );
        self::assertCount($expectedCount, $symbolsRegistry);
    }
}
