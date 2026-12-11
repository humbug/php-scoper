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

namespace Humbug\PhpScoper\Bridge\Laravel;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Scoper\Composer\ComposerFile;
use Humbug\PhpScoper\Scoper\Composer\ComposerFileType;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use function Safe\json_decode;
use function Safe\json_encode;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;

/**
 * @internal
 */
#[CoversClass(LaravelComposerFileScoper::class)]
final class LaravelComposerFileScoperTest extends TestCase
{
    #[DataProvider('composerFileProvider')]
    public function test_it_scopes_the_laravel_configuration_of_a_composer_file(
        SymbolsConfiguration $symbolsConfiguration,
        ComposerFileType $type,
        string $contents,
        string $expected,
    ): void {
        $composerFileScoper = new LaravelComposerFileScoper(
            'Foo',
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                $symbolsConfiguration,
            ),
        );

        $decodedContents = json_decode($contents);
        self::assertInstanceOf(stdClass::class, $decodedContents);

        $composerFileScoper->scopeComposerFile(
            new ComposerFile($type, 'file.json', $decodedContents),
        );

        $actual = json_encode(
            $decodedContents,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );

        self::assertSame($expected, $actual);
    }

    public static function composerFileProvider(): iterable
    {
        yield 'package without Laravel configuration' => [
            SymbolsConfiguration::create(),
            ComposerFileType::ComposerJson,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "branch-alias": {
                            "dev-main": "1.x-dev"
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "branch-alias": {
                            "dev-main": "1.x-dev"
                        }
                    }
                }
                JSON,
        ];

        yield 'providers' => [
            SymbolsConfiguration::create(),
            ComposerFileType::ComposerJson,
            <<<'JSON'
                {
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\FooServiceProvider",
                                "Acme\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Foo\\Acme\\FooServiceProvider",
                                "Foo\\Acme\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider of an excluded namespace' => [
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            ComposerFileType::ComposerJson,
            <<<'JSON'
                {
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\FooServiceProvider",
                                "Other\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\FooServiceProvider",
                                "Foo\\Other\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'providers of the installed packages' => [
            SymbolsConfiguration::create(),
            ComposerFileType::InstalledJson,
            <<<'JSON'
                {
                    "packages": [
                        {
                            "name": "acme/foo",
                            "extra": {
                                "laravel": {
                                    "providers": [
                                        "Acme\\FooServiceProvider"
                                    ]
                                }
                            }
                        },
                        {
                            "name": "acme/bar"
                        }
                    ]
                }
                JSON,
            <<<'JSON'
                {
                    "packages": [
                        {
                            "name": "acme/foo",
                            "extra": {
                                "laravel": {
                                    "providers": [
                                        "Foo\\Acme\\FooServiceProvider"
                                    ]
                                }
                            }
                        },
                        {
                            "name": "acme/bar"
                        }
                    ]
                }
                JSON,
        ];
    }
}
