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

namespace Humbug\PhpScoper\PhpParser;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\PhpParser\Printer\StandardPrinter;
use Humbug\PhpScoper\PhpParser\Traverser\TraverserFactory;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Scoper\FakeScoper;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PhpParser\PrettyPrinter\Standard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use function Humbug\PhpScoper\create_parser;

/**
 * @internal
 */
#[CoversClass(StringNodePrefixer::class)]
final class StringNodePrefixerTest extends TestCase
{
    /**
     * @param list<array{string, string, array<string, mixed>}> $expectedRecords
     */
    #[DataProvider('codeProvider')]
    public function test_it_warns_when_the_php_code_of_a_string_cannot_be_parsed(
        string $code,
        array $expectedRecords,
    ): void {
        $logger = new RecordingLogger();

        self::createScoper($logger)->scope('src/Foo.php', $code);

        self::assertSame($expectedRecords, $logger->records);
    }

    public static function codeProvider(): iterable
    {
        yield 'nowdoc with PHP code that cannot be parsed' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php new \Foo\Bar(
                CODE;
                PHP,
            'expectedRecords' => [
                [
                    LogLevel::WARNING,
                    'The PHP code of the nowdoc (src/Foo.php:5) could not be parsed and is left unscoped: Syntax error, unexpected EOF.',
                    [
                        'file' => 'src/Foo.php',
                        'line' => 5,
                    ],
                ],
            ],
        ];

        yield 'eval() call with PHP code that cannot be parsed' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                eval('?><?php new \Foo\Bar(');
                PHP,
            'expectedRecords' => [
                [
                    LogLevel::WARNING,
                    'The PHP code of the eval() call (src/Foo.php:5) could not be parsed and is left unscoped: Syntax error, unexpected EOF.',
                    [
                        'file' => 'src/Foo.php',
                        'line' => 5,
                    ],
                ],
            ],
        ];

        yield 'nowdoc with valid PHP code' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php new \Foo\Bar();
                CODE;
                PHP,
            'expectedRecords' => [],
        ];

        yield 'nowdoc with PHP code that cannot be parsed and has no name to prefix' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php

                // This file has been generated.

                return [[

                CODE;
                PHP,
            'expectedRecords' => [],
        ];

        yield 'nowdoc with PHP code that cannot be parsed and has an unqualified name' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php return [new Foo(
                CODE;
                PHP,
            'expectedRecords' => [
                [
                    LogLevel::WARNING,
                    'The PHP code of the nowdoc (src/Foo.php:5) could not be parsed and is left unscoped: Syntax error, unexpected EOF.',
                    [
                        'file' => 'src/Foo.php',
                        'line' => 5,
                    ],
                ],
            ],
        ];

        yield 'nowdoc without an opening PHP tag' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                new \Foo\Bar(
                CODE;
                PHP,
            'expectedRecords' => [],
        ];

        yield 'heredoc with PHP code that cannot be parsed' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<CODE
                <?php new \Foo\Bar(
                CODE;
                PHP,
            'expectedRecords' => [],
        ];

        yield 'eval() call without an opening PHP tag' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                eval('new \Foo\Bar(');
                PHP,
            'expectedRecords' => [],
        ];

        yield 'nowdoc nested in a nowdoc, with PHP code that cannot be parsed' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php

                $inner = <<<'INNER'
                <?php new \Foo\Bar(
                INNER;
                CODE;
                PHP,
            'expectedRecords' => [
                [
                    LogLevel::WARNING,
                    'The PHP code of the nowdoc (src/Foo.php(5) : nowdoc code:3) could not be parsed and is left unscoped: Syntax error, unexpected EOF.',
                    [
                        'file' => 'src/Foo.php(5) : nowdoc code',
                        'line' => 3,
                    ],
                ],
            ],
        ];

        yield 'eval() call nested in a nowdoc, with PHP code that cannot be parsed' => [
            'code' => <<<'PHP'
                <?php

                namespace Acme;

                $code = <<<'CODE'
                <?php

                eval('?><?php new \Foo\Bar(');
                CODE;
                PHP,
            'expectedRecords' => [
                [
                    LogLevel::WARNING,
                    'The PHP code of the eval() call (src/Foo.php(5) : nowdoc code:3) could not be parsed and is left unscoped: Syntax error, unexpected EOF.',
                    [
                        'file' => 'src/Foo.php(5) : nowdoc code',
                        'line' => 3,
                    ],
                ],
            ],
        ];
    }

    private static function createScoper(RecordingLogger $logger): PhpScoper
    {
        return new PhpScoper(
            parser: create_parser(),
            decoratedScoper: new FakeScoper(),
            traverserFactory: new TraverserFactory(
                new ConfigurationSymbolReflector(
                    InternalSymbolReflector::createEmpty(),
                    SymbolsConfiguration::create(),
                ),
                'Humbug',
                new SymbolRecorder(),
                cloneStatements: false,
                logger: $logger,
            ),
            printer: new StandardPrinter(new Standard()),
        );
    }
}
