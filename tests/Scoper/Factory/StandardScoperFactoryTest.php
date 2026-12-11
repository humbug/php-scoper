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

use Humbug\PhpScoper\Bridge\Bridge;
use Humbug\PhpScoper\Bridge\BridgeChain;
use Humbug\PhpScoper\Bridge\Laravel\LaravelBridge;
use Humbug\PhpScoper\Bridge\Symfony\SymfonyBridge;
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
            BridgeChain::createWithBuiltInBridges(),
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

    #[DataProvider('bridgeProvider')]
    public function test_it_creates_a_scoper_using_the_bridge(
        Bridge $bridge,
        string $filePath,
        string $contents,
        string $expected,
    ): void {
        $container = new Container();

        $factory = new StandardScoperFactory(
            new ConfigurationSymbolReflectorFactory(
                InternalSymbolReflector::createEmpty(),
            ),
            $container->getParserFactory(),
            $container->getPrinterFactory(),
            $bridge,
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
            ),
            new SymbolRecorder(),
        );

        $actual = $scoper->scope($filePath, $contents);

        self::assertSame($expected, $actual);
    }

    public static function bridgeProvider(): iterable
    {
        $composerJson = <<<'JSON'
            {
                "autoload": {
                    "psr-4": {
                        "Acme\\": "src\/"
                    }
                },
                "extra": {
                    "laravel": {
                        "providers": [
                            "Acme\\FooServiceProvider"
                        ]
                    }
                }
            }
            JSON;

        $servicesYaml = <<<'YAML'
            services:
                Acme\Foo: ~

            YAML;

        yield 'Composer file without bridge' => [
            'bridge' => new BridgeChain([]),
            'filePath' => 'composer.json',
            'contents' => $composerJson,
            'expected' => <<<'JSON'
                {
                    "autoload": {
                        "psr-4": {
                            "_Humbug\\Acme\\": "src\/"
                        }
                    },
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'Composer file with the Laravel bridge' => [
            'bridge' => new LaravelBridge(),
            'filePath' => 'composer.json',
            'contents' => $composerJson,
            'expected' => <<<'JSON'
                {
                    "autoload": {
                        "psr-4": {
                            "_Humbug\\Acme\\": "src\/"
                        }
                    },
                    "extra": {
                        "laravel": {
                            "providers": [
                                "_Humbug\\Acme\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        $bladeTemplate = <<<'BLADE'
            <?php $posts = \Acme\Post::all(); ?>
            <p>{{ \Acme\Post::count() }}</p>

            BLADE;

        yield 'Blade template without bridge' => [
            'bridge' => new BridgeChain([]),
            'filePath' => 'resources/views/posts.blade.php',
            'contents' => $bladeTemplate,
            'expected' => <<<'BLADE'
                <?php

                namespace _Humbug;

                $posts = \_Humbug\Acme\Post::all();
                ?>
                <p>{{ \Acme\Post::count() }}</p>

                BLADE.'<?php '."\n",
        ];

        yield 'Blade template with the Laravel bridge' => [
            'bridge' => new LaravelBridge(),
            'filePath' => 'resources/views/posts.blade.php',
            'contents' => $bladeTemplate,
            'expected' => <<<'BLADE'
                <?php $posts = \_Humbug\Acme\Post::all(); ?>
                <p>{{ \_Humbug\Acme\Post::count() }}</p>

                BLADE,
        ];

        yield 'Symfony service file without bridge' => [
            'bridge' => new BridgeChain([]),
            'filePath' => 'config/services.yaml',
            'contents' => $servicesYaml,
            'expected' => $servicesYaml,
        ];

        yield 'Symfony service file with the Symfony bridge' => [
            'bridge' => new SymfonyBridge(),
            'filePath' => 'config/services.yaml',
            'contents' => $servicesYaml,
            'expected' => <<<'YAML'
                services:
                    _Humbug\Acme\Foo: ~

                YAML,
        ];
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
            $container->getBridge(),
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
