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

namespace Humbug\PhpScoper\PhpParser\Traverser;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\PhpParser\Parser\FakeParser;
use Humbug\PhpScoper\PhpParser\Printer\FakePrinter;
use Humbug\PhpScoper\Scoper\FakeScoper;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @internal
 */
#[CoversClass(TraverserFactory::class)]
class TraverserFactoryTest extends TestCase
{
    public function test_creates_a_new_traverser_at_each_call(): void
    {
        $prefix = 'Humbug';
        $phpScoper = new PhpScoper(
            parser: new FakeParser(),
            decoratedScoper: new FakeScoper(),
            traverserFactory: (new ReflectionClass(TraverserFactory::class))->newInstanceWithoutConstructor(),
            printer: new FakePrinter(),
        );
        $symbolRecorder = new SymbolRecorder();

        $traverserFactory = new TraverserFactory(
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
            $prefix,
            $symbolRecorder,
            cloneStatements: false,
        );

        $firstTraverser = $traverserFactory->create($phpScoper, 'file.php');
        $secondTraverser = $traverserFactory->create($phpScoper, 'file.php');

        self::assertNotSame($firstTraverser, $secondTraverser);
    }

    /**
     * @param class-string $expectedTraverserClass
     */
    #[DataProvider('cloneStatementsProvider')]
    public function test_it_clones_the_statements_only_if_configured_to(
        bool $cloneStatements,
        string $expectedTraverserClass,
    ): void {
        $phpScoper = new PhpScoper(
            parser: new FakeParser(),
            decoratedScoper: new FakeScoper(),
            traverserFactory: (new ReflectionClass(TraverserFactory::class))->newInstanceWithoutConstructor(),
            printer: new FakePrinter(),
        );

        $traverserFactory = new TraverserFactory(
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
            'Humbug',
            new SymbolRecorder(),
            $cloneStatements,
        );

        $traverser = $traverserFactory->create($phpScoper, 'file.php');

        self::assertInstanceOf($expectedTraverserClass, $traverser);
    }

    public static function cloneStatementsProvider(): iterable
    {
        yield 'clones the statements' => [true, CloningNodeTraverser::class];

        yield 'does not clone the statements' => [false, NormalizingNodeTraverser::class];
    }
}
