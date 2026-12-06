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

namespace Humbug\PhpScoper\PhpParser\NodeVisitor;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\PhpParser\TraverserFactory;
use Humbug\PhpScoper\Scoper\FakeScoper;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\EnrichedReflector;
use Humbug\PhpScoper\Symbol\FunctionAliasParameter;
use Humbug\PhpScoper\Symbol\FunctionAliasSignature;
use Humbug\PhpScoper\Symbol\Reflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use Humbug\PhpScoper\Symbol\SymbolsRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FunctionIdentifierRecorder::class)]
final class FunctionIdentifierRecorderTest extends TestCase
{
    /**
     * @param array<string, FunctionAliasSignature> $expectedSignatures
     */
    #[DataProvider('provideFunctionDeclaration')]
    public function test_it_records_the_signature_of_the_declared_functions(
        string $code,
        array $expectedSignatures,
        ?SymbolsConfiguration $symbolsConfiguration = null,
    ): void {
        $symbolsRegistry = new SymbolsRegistry();

        self::createScoper(
            $symbolsConfiguration ?? SymbolsConfiguration::create(),
            $symbolsRegistry,
        )->scope('file.php', $code);

        self::assertEquals(
            $expectedSignatures,
            $symbolsRegistry->getRecordedFunctionSignatures(),
        );
    }

    public static function provideFunctionDeclaration(): iterable
    {
        yield 'no by-reference parameter' => [
            <<<'PHP'
                <?php

                function foo($a, $b = 1) {}
                PHP,
            ['foo' => new FunctionAliasSignature()],
        ];

        yield 'by-reference parameter' => [
            <<<'PHP'
                <?php

                function foo(int &$counter, int $step = 1): void {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('counter', byReference: true),
                    ],
                ),
            ],
        ];

        yield 'parameters up to the last by-reference one' => [
            <<<'PHP'
                <?php

                function foo($a, &$b, $c, &$d, $e) {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a'),
                        new FunctionAliasParameter('b', byReference: true),
                        new FunctionAliasParameter('c'),
                        new FunctionAliasParameter('d', byReference: true),
                    ],
                ),
            ],
        ];

        yield 'literal default values' => [
            <<<'PHP'
                <?php

                function foo($a = 10, $b = -1.5, $c = 'x', $d = [1, 'k' => TRUE], $e = Null, &$f = null) {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a', defaultValue: '10'),
                        new FunctionAliasParameter('b', defaultValue: '-1.5'),
                        new FunctionAliasParameter('c', defaultValue: "'x'"),
                        new FunctionAliasParameter('d', defaultValue: "[1, 'k' => true]"),
                        new FunctionAliasParameter('e', defaultValue: 'null'),
                        new FunctionAliasParameter('f', byReference: true, defaultValue: 'null'),
                    ],
                ),
            ],
        ];

        yield 'internal constant default values in a namespace' => [
            <<<'PHP'
                <?php

                namespace Acme;

                function foo($a = PHP_EOL, $b = \E_ALL, &$c = null) {}
                PHP,
            [
                'Acme\foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a', defaultValue: '\PHP_EOL'),
                        new FunctionAliasParameter('b', defaultValue: '\E_ALL'),
                        new FunctionAliasParameter('c', byReference: true, defaultValue: 'null'),
                    ],
                ),
            ],
            SymbolsConfiguration::create(
                exposedFunctions: SymbolRegistry::create(['Acme\foo']),
            ),
        ];

        yield 'user constant default value' => [
            <<<'PHP'
                <?php

                function foo($a = FOO, &$b = null) {}
                PHP,
            ['foo' => new FunctionAliasSignature()],
        ];

        yield 'class constant default value' => [
            <<<'PHP'
                <?php

                function foo($a = Bar::BAZ, &$b = null) {}
                PHP,
            ['foo' => new FunctionAliasSignature()],
        ];

        yield 'magic constant default value' => [
            <<<'PHP'
                <?php

                function foo($a = __DIR__, &$b = null) {}
                PHP,
            ['foo' => new FunctionAliasSignature()],
        ];

        yield 'unsupported default value after the last by-reference parameter' => [
            <<<'PHP'
                <?php

                function foo(&$a, $b = FOO) {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a', byReference: true),
                    ],
                ),
            ],
        ];

        yield 'optional parameter before a required one' => [
            <<<'PHP'
                <?php

                function foo($a = 1, &$b) {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a'),
                        new FunctionAliasParameter('b', byReference: true),
                    ],
                ),
            ],
        ];

        yield 'by-reference variadic parameter' => [
            <<<'PHP'
                <?php

                function foo($a, &...$b) {}
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a'),
                        new FunctionAliasParameter('b', byReference: true, variadic: true),
                    ],
                ),
            ],
        ];

        yield 'returns by reference' => [
            <<<'PHP'
                <?php

                function &foo($a) {}
                PHP,
            ['foo' => new FunctionAliasSignature(returnsByReference: true)],
        ];

        yield 'declarations that give the same signature' => [
            <<<'PHP'
                <?php

                if (PHP_VERSION_ID >= 80000) {
                    function foo(&$a, $b) {}
                } else {
                    function foo(&$a) {}
                }
                PHP,
            [
                'foo' => new FunctionAliasSignature(
                    parameters: [
                        new FunctionAliasParameter('a', byReference: true),
                    ],
                ),
            ],
        ];

        yield 'declarations that give different signatures' => [
            <<<'PHP'
                <?php

                if (PHP_VERSION_ID >= 80000) {
                    function foo(&$a) {}
                } else {
                    function foo($a) {}
                }
                PHP,
            ['foo' => new FunctionAliasSignature()],
        ];

        yield 'function called but not declared' => [
            <<<'PHP'
                <?php

                namespace Acme;

                \foo($a);
                PHP,
            [],
        ];
    }

    private static function createScoper(
        SymbolsConfiguration $symbolsConfiguration,
        SymbolsRegistry $symbolsRegistry,
    ): PhpScoper {
        $container = new Container();

        return new PhpScoper(
            $container->getParser(),
            new FakeScoper(),
            new TraverserFactory(
                new EnrichedReflector(
                    Reflector::createWithPhpStormStubs(),
                    $symbolsConfiguration,
                ),
                'Humbug',
                $symbolsRegistry,
            ),
            $container->getPrinter(),
        );
    }
}
