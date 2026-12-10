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
use Humbug\PhpScoper\PhpParser\Printer\StandardPrinter;
use Humbug\PhpScoper\PhpParser\Traverser\TraverserFactory;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Scoper\FakeScoper;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PhpParser\PrettyPrinter\Standard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use function Humbug\PhpScoper\create_parser;
use function sprintf;

/**
 * @internal
 */
#[CoversClass(ConstStmtReplacer::class)]
final class ConstStmtReplacerTest extends TestCase
{
    /**
     * @param list<string>                                      $exposedConstants
     * @param list<array{string, string, array<string, mixed>}> $expectedRecords
     */
    #[DataProvider('constantDeclarationProvider')]
    public function test_it_warns_when_the_attributes_of_an_exposed_constant_are_dropped(
        string $code,
        bool $exposeGlobalConstants,
        array $exposedConstants,
        array $expectedRecords,
    ): void {
        $logger = new RecordingLogger();
        $scoper = self::createScoper($exposeGlobalConstants, $exposedConstants, $logger);

        $scoper->scope('src/constants.php', $code);

        self::assertSame($expectedRecords, $logger->records);
    }

    public static function constantDeclarationProvider(): iterable
    {
        yield 'exposed namespaced constant with an attribute' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                #[\Deprecated]
                const OLD = 1;
                PHP,
            'exposeGlobalConstants' => false,
            'exposedConstants' => ['Acme\OLD'],
            'expectedRecords' => [
                self::createDroppedAttributesRecord('Acme\OLD', line: 5),
            ],
        ];

        yield 'exposed namespaced constant with several attribute groups' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                #[\Deprecated]
                #[Meta, Other]
                const OLD = 1;
                PHP,
            'exposeGlobalConstants' => false,
            'exposedConstants' => ['Acme\OLD'],
            'expectedRecords' => [
                self::createDroppedAttributesRecord('Acme\OLD', line: 5),
            ],
        ];

        yield 'global constant with an attribute, exposed by expose-global-constants' => [
            'code' => <<<'PHP'
                <?php

                #[\Deprecated]
                const OLD = 1;
                PHP,
            'exposeGlobalConstants' => true,
            'exposedConstants' => [],
            'expectedRecords' => [
                self::createDroppedAttributesRecord('OLD', line: 3),
            ],
        ];

        yield 'exposed namespaced constant without attributes' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                const OLD = 1;
                PHP,
            'exposeGlobalConstants' => false,
            'exposedConstants' => ['Acme\OLD'],
            'expectedRecords' => [],
        ];

        yield 'non-exposed namespaced constant with an attribute' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                #[\Deprecated]
                const OLD = 1;
                PHP,
            'exposeGlobalConstants' => false,
            'exposedConstants' => [],
            'expectedRecords' => [],
        ];
    }

    /**
     * @param list<string> $exposedConstants
     */
    private static function createScoper(
        bool $exposeGlobalConstants,
        array $exposedConstants,
        RecordingLogger $logger,
    ): PhpScoper {
        return new PhpScoper(
            parser: create_parser(),
            decoratedScoper: new FakeScoper(),
            traverserFactory: new TraverserFactory(
                new ConfigurationSymbolReflector(
                    InternalSymbolReflector::createEmpty(),
                    SymbolsConfiguration::create(
                        exposeGlobalConstants: $exposeGlobalConstants,
                        exposedConstants: SymbolRegistry::createForConstants($exposedConstants),
                    ),
                ),
                'Humbug',
                new SymbolRecorder(),
                cloneStatements: false,
                logger: $logger,
            ),
            printer: new StandardPrinter(new Standard()),
        );
    }

    /**
     * @return array{string, string, array<string, mixed>}
     */
    private static function createDroppedAttributesRecord(string $constant, int $line): array
    {
        return [
            LogLevel::WARNING,
            sprintf(
                'The attributes of the exposed constant "%s" (src/constants.php:%d) are dropped: it is declared with define(), which cannot carry attributes.',
                $constant,
                $line,
            ),
            [
                'constant' => $constant,
                'file' => 'src/constants.php',
                'line' => $line,
            ],
        ];
    }
}
