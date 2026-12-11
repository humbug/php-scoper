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

namespace Humbug\PhpScoper\Scoper;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\PhpParser\Parser\FakeParser;
use Humbug\PhpScoper\PhpParser\Printer\FakePrinter;
use Humbug\PhpScoper\PhpParser\Printer\FormatPreservingPrinter;
use Humbug\PhpScoper\PhpParser\Printer\Printer;
use Humbug\PhpScoper\PhpParser\Printer\StandardPrinter;
use Humbug\PhpScoper\PhpParser\Traverser\TraverserFactory;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use Humbug\PhpScoper\Throwable\ParsingException;
use LogicException;
use PhpParser\Error as PhpParserError;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\NodeTraverserInterface;
use PhpParser\Parser;
use PhpParser\PrettyPrinter\Standard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use function Humbug\PhpScoper\create_parser;
use function str_replace;

/**
 * @internal
 */
#[CoversClass(PhpScoperTest::class)]
class PhpScoperTest extends TestCase
{
    use ProphecyTrait;

    private const PREFIX = 'Humbug';

    private Scoper $scoper;

    /**
     * @var ObjectProphecy<Scoper>
     */
    private ObjectProphecy $decoratedScoperProphecy;

    private Scoper $decoratedScoper;

    /**
     * @var ObjectProphecy<TraverserFactory>
     */
    private ObjectProphecy $traverserFactoryProphecy;

    private TraverserFactory $traverserFactory;

    /**
     * @var ObjectProphecy<Parser>
     */
    private ObjectProphecy $parserProphecy;

    private Parser $parser;

    private SymbolRecorder $symbolRecorder;

    private Printer $printer;

    protected function setUp(): void
    {
        $this->decoratedScoperProphecy = $this->prophesize(Scoper::class);
        $this->decoratedScoper = $this->decoratedScoperProphecy->reveal();

        $this->traverserFactoryProphecy = $this->prophesize(TraverserFactory::class);
        $this->traverserFactory = $this->traverserFactoryProphecy->reveal();

        $this->parserProphecy = $this->prophesize(Parser::class);
        $this->parserProphecy->getTokens()->willReturn([]);
        $this->parser = $this->parserProphecy->reveal();

        $this->symbolRecorder = new SymbolRecorder();
        $this->printer = new FormatPreservingPrinter(new Standard());

        $this->scoper = $this->createScoper(preserveFormatting: true);
    }

    #[DataProvider('providePhpFiles')]
    public function test_can_scope_php_files(
        bool $preserveFormatting,
        string $filePath,
        string $contents,
        string $expected,
    ): void {
        $scoper = $this->createScoper($preserveFormatting);

        $actual = $scoper->scope($filePath, $contents);

        self::assertSame($expected, $actual);
    }

    public static function providePhpFiles(): iterable
    {
        yield 'PHP file' => [
            'preserveFormatting' => true,
            'filePath' => 'file.php',
            'contents' => <<<'PHP'
                <?php

                echo "Humbug!";
                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                echo "Humbug!";

                PHP,
        ];

        yield 'PHP file with the wrong extension' => [
            'preserveFormatting' => true,
            'filePath' => 'file',
            'contents' => <<<'PHP'
                <?php

                echo "Humbug!";

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                echo "Humbug!";

                PHP,
        ];

        yield 'PHP executable' => [
            'preserveFormatting' => true,
            'filePath' => 'hello',
            'contents' => <<<'PHP'
                #!/usr/bin/env php
                <?php

                echo "Hello world";
                PHP,
            'expected' => <<<'PHP'
                #!/usr/bin/env php
                <?php

                namespace Humbug;

                echo "Hello world";

                PHP,
        ];

        yield 'PHP executable with several statements' => [
            'preserveFormatting' => true,
            'filePath' => 'hello',
            'contents' => <<<'PHP'
                #!/usr/bin/env php
                <?php

                echo "Hello";
                echo "world";

                PHP,
            'expected' => str_replace(
                '<?php',
                '<?php ',
                <<<'PHP'
                    #!/usr/bin/env php
                    <?php
                    namespace Humbug;

                    echo "Hello";
                    echo "world";

                    PHP,
            ),
        ];

        yield 'PHP file with only a short echo tag' => [
            'preserveFormatting' => true,
            'filePath' => 'file.php',
            'contents' => <<<'PHP'
                <?= 'Hello';
                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                echo 'Hello';

                PHP,
        ];

        yield 'PHP file with a custom formatting' => [
            'preserveFormatting' => true,
            'filePath' => 'file.php',
            'contents' => <<<'PHP'
                <?php

                echo   "Humbug!" ;
                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                echo   "Humbug!" ;

                PHP,
        ];

        yield 'PHP file with a custom formatting without preserving the formatting' => [
            'preserveFormatting' => false,
            'filePath' => 'file.php',
            'contents' => <<<'PHP'
                <?php

                echo   "Humbug!" ;
                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug;

                echo "Humbug!";

                PHP,
        ];
    }

    #[DataProvider('provideNonPhpFiles')]
    public function test_does_not_scope_non_php_files(
        string $filePath,
        string $contents,
    ): void {
        $this->decoratedScoperProphecy
            ->scope($filePath, $contents)
            ->willReturn($expected = 'Scoped content');

        $this->traverserFactoryProphecy
            ->create(Argument::cetera())
            ->willThrow(new LogicException('Unexpected call.'));

        $scoper = new PhpScoper(
            parser: new FakeParser(),
            decoratedScoper: $this->decoratedScoper,
            traverserFactory: $this->traverserFactory,
            printer: new FakePrinter(),
        );

        $actual = $scoper->scope($filePath, $contents);

        self::assertSame($expected, $actual);

        $this->decoratedScoperProphecy
            ->scope(Argument::cetera())
            ->shouldHaveBeenCalledTimes(1);
    }

    public static function provideNonPhpFiles(): iterable
    {
        yield 'file with a non-PHP extension' => [
            'filePath' => 'file.yaml',
            'contents' => '',
        ];

        yield 'non-PHP executable' => [
            'filePath' => 'hello',
            'contents' => <<<'PHP'
                #!/usr/bin/env bash
                <?php

                echo "Hello world";
                PHP,
        ];
    }

    public function test_cannot_scope_an_invalid_php_file(): void
    {
        $filePath = 'invalid-file.php';
        $contents = <<<'PHP'
            <?php

            $class = ;

            PHP;

        $this->expectExceptionObject(
            new ParsingException(
                'Could not parse the file "invalid-file.php".',
                previous: new PhpParserError('Syntax error, unexpected \';\' on line 3'),
            ),
        );

        $this->scoper->scope($filePath, $contents);
    }

    public function test_creates_a_new_traverser_for_each_file(): void
    {
        $files = [
            'file1.php' => 'file1',
            'file2.php' => 'file2',
        ];

        $this->decoratedScoperProphecy
            ->scope(Argument::any(), Argument::any())
            ->willReturn('Scoped content');

        $this->parserProphecy
            ->parse('file1')
            ->willReturn($file1Stmts = [
                new Name('file1'),
            ]);
        $this->parserProphecy
            ->parse('file2')
            ->willReturn($file2Stmts = [
                new Name('file2'),
            ]);

        $firstTraverserProphecy = $this->prophesize(NodeTraverserInterface::class);
        $firstTraverserProphecy
            ->traverse(Argument::that(self::createStmtsMatcher($file1Stmts)))
            ->willReturn([]);

        $secondTraverserProphecy = $this->prophesize(NodeTraverserInterface::class);
        $secondTraverserProphecy
            ->traverse(Argument::that(self::createStmtsMatcher($file2Stmts)))
            ->willReturn([]);

        $i = 0;
        $this->traverserFactoryProphecy
            ->create(
                Argument::that(
                    static function () use (&$i): bool {
                        ++$i;

                        return 1 === $i;
                    },
                ),
                'file1.php',
            )
            ->willReturn($firstTraverserProphecy->reveal());

        $this->traverserFactoryProphecy
            ->create(
                Argument::that(
                    static function () use (&$i): bool {
                        ++$i;

                        // It is 4 instead of 2 because Prophecy will check all
                        // registered calls even if the first one matches.
                        // So it will call this one too for the first file
                        // hence by the time it is the 2nd call for the 2nd file
                        // we are at the 4th call.
                        return 4 === $i;
                    },
                ),
                'file2.php',
            )
            ->willReturn($secondTraverserProphecy->reveal());

        $scoper = new PhpScoper(
            $this->parser,
            new FakeScoper(),
            $this->traverserFactory,
            new StandardPrinter(new Standard()),
        );

        foreach ($files as $file => $contents) {
            $scoper->scope($file, $contents);
        }

        $this->parserProphecy
            ->parse(Argument::cetera())
            ->shouldHaveBeenCalledTimes(2);
        $this->traverserFactoryProphecy
            ->create(Argument::cetera())
            ->shouldHaveBeenCalledTimes(2);
        $firstTraverserProphecy
            ->traverse(Argument::cetera())
            ->shouldHaveBeenCalledTimes(1);
        $secondTraverserProphecy
            ->traverse(Argument::cetera())
            ->shouldHaveBeenCalledTimes(1);
    }

    private function createScoper(bool $preserveFormatting): Scoper
    {
        return new PhpScoper(
            create_parser(),
            new FakeScoper(),
            new TraverserFactory(
                new ConfigurationSymbolReflector(
                    InternalSymbolReflector::createEmpty(),
                    SymbolsConfiguration::create(),
                ),
                self::PREFIX,
                $this->symbolRecorder,
                cloneStatements: $preserveFormatting,
            ),
            $preserveFormatting
                ? $this->printer
                : new StandardPrinter(new Standard()),
        );
    }

    /**
     * @param Node[] $expectedStmts
     *
     * @return callable(array<Node>):bool
     */
    private static function createStmtsMatcher(array $expectedStmts): callable
    {
        $printer = new Standard();

        return static fn (array $stmts): bool => $printer->prettyPrint($stmts) === $printer->prettyPrint($expectedStmts);
    }
}
