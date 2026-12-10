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

namespace Humbug\PhpScoper\Scoper\Factory;

use Humbug\PhpScoper\Configuration\Configuration;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\Patcher\FakePatcher;
use Humbug\PhpScoper\Patcher\PatcherChain;
use Humbug\PhpScoper\PhpParser\Parser\DummyParserFactory;
use Humbug\PhpScoper\PhpParser\Parser\FakeParser;
use Humbug\PhpScoper\PhpParser\Printer\DummyPrinterFactory;
use Humbug\PhpScoper\PhpParser\Printer\FakePrinter;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(StandardScoperFactory::class)]
final class StandardScoperFactoryTest extends TestCase
{
    public function test_it_can_create_a_scoper(): void
    {
        $factory = new StandardScoperFactory(
            new ConfigurationSymbolReflectorFactory(
                InternalSymbolReflector::createEmpty(),
            ),
            new DummyParserFactory(new FakeParser()),
            new DummyPrinterFactory(new FakePrinter()),
        );

        $factory->createScoper(
            new Configuration(
                path: null,
                outputDir: null,
                prefix: '_Humbug',
                phpVersion: null,
                filesWithContents: [],
                excludedFilesWithContents: [],
                patcher: new FakePatcher(),
                symbolsConfiguration: SymbolsConfiguration::create(),
            ),
            new SymbolRecorder(),
        );

        $this->addToAssertionCount(1);
    }

    #[DataProvider('formattingProvider')]
    public function test_it_creates_a_scoper_preserving_the_formatting_as_configured(
        bool $preserveFormatting,
        string $expected,
    ): void {
        $container = new Container();

        $factory = new StandardScoperFactory(
            new ConfigurationSymbolReflectorFactory(
                InternalSymbolReflector::createEmpty(),
            ),
            $container->getParserFactory(),
            $container->getPrinterFactory(),
        );

        $scoper = $factory->createScoper(
            new Configuration(
                path: null,
                outputDir: null,
                prefix: '_Humbug',
                phpVersion: null,
                filesWithContents: [],
                excludedFilesWithContents: [],
                patcher: new PatcherChain(),
                symbolsConfiguration: SymbolsConfiguration::create(),
                preserveFormatting: $preserveFormatting,
            ),
            new SymbolRecorder(),
        );

        $actual = $scoper->scope(
            'file.php',
            <<<'PHP'
                <?php

                echo   "Humbug!" ;
                PHP,
        );

        self::assertSame($expected, $actual);
    }

    public static function formattingProvider(): iterable
    {
        yield 'formatting preserved' => [
            'preserveFormatting' => true,
            'expected' => <<<'PHP'
                <?php

                namespace _Humbug;

                echo   "Humbug!" ;

                PHP,
        ];

        yield 'formatting not preserved' => [
            'preserveFormatting' => false,
            'expected' => <<<'PHP'
                <?php

                namespace _Humbug;

                echo "Humbug!";

                PHP,
        ];
    }
}
