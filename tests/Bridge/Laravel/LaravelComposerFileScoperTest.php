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
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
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
    private const PREFIX = 'Prefix';

    #[DataProvider('composerFileProvider')]
    public function test_it_scopes_the_laravel_configuration_of_a_composer_file(
        SymbolsConfiguration $symbolsConfiguration,
        ComposerFileType $type,
        string $contents,
        string $expected,
    ): void {
        $composerFileScoper = new LaravelComposerFileScoper(
            self::PREFIX,
            (new ConfigurationSymbolReflectorFactory(
                InternalSymbolReflector::createWithPhpStormStubs(),
            ))->create($symbolsConfiguration),
        );

        $decodedContents = json_decode($contents);
        self::assertInstanceOf(stdClass::class, $decodedContents);

        $composerFileScoper->scopeComposerFile(
            new ComposerFile($type, 'file.json', $decodedContents),
        );

        self::assertSame($expected, self::encode($decodedContents));
    }

    public static function composerFileProvider(): iterable
    {
        foreach (self::packageProvider() as $title => [$symbolsConfiguration, $package, $expectedPackage]) {
            yield '[composer.json] '.$title => [
                $symbolsConfiguration,
                ComposerFileType::ComposerJson,
                $package,
                $expectedPackage,
            ];

            yield '[installed.json] '.$title => [
                $symbolsConfiguration,
                ComposerFileType::InstalledJson,
                self::createInstalledJson($package),
                self::createInstalledJson($expectedPackage),
            ];
        }

        yield '[installed.json] several packages' => [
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
                                        "Acme\\Foo\\FooServiceProvider"
                                    ]
                                }
                            }
                        },
                        {
                            "name": "acme/bar"
                        },
                        {
                            "name": "acme/baz",
                            "extra": {
                                "laravel": {
                                    "aliases": {
                                        "Baz": "Acme\\Baz\\Facades\\Baz"
                                    }
                                }
                            }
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
                                        "Prefix\\Acme\\Foo\\FooServiceProvider"
                                    ]
                                }
                            }
                        },
                        {
                            "name": "acme/bar"
                        },
                        {
                            "name": "acme/baz",
                            "extra": {
                                "laravel": {
                                    "aliases": {
                                        "Baz": "Prefix\\Acme\\Baz\\Facades\\Baz"
                                    }
                                }
                            }
                        }
                    ]
                }
                JSON,
        ];
    }

    /**
     * @return iterable<string, array{SymbolsConfiguration, string, string}>
     */
    private static function packageProvider(): iterable
    {
        yield 'package without extra' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo"
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo"
                }
                JSON,
        ];

        yield 'package without Laravel configuration' => [
            SymbolsConfiguration::create(),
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

        yield 'extra is not an object' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": "Acme\\Foo\\FooServiceProvider"
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": "Acme\\Foo\\FooServiceProvider"
                }
                JSON,
        ];

        yield 'extra is an empty list' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": []
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": []
                }
                JSON,
        ];

        yield 'Laravel configuration is not an object' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": "Acme\\Foo\\FooServiceProvider"
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": "Acme\\Foo\\FooServiceProvider"
                    }
                }
                JSON,
        ];

        yield 'Laravel configuration is a list' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": [
                            "Acme\\Foo\\FooServiceProvider"
                        ]
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": [
                            "Acme\\Foo\\FooServiceProvider"
                        ]
                    }
                }
                JSON,
        ];

        yield 'Laravel configuration is null' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": null
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": null
                    }
                }
                JSON,
        ];

        yield 'package names to not discover' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "dont-discover": [
                                "acme/bar",
                                "*"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "dont-discover": [
                                "acme/bar",
                                "*"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'providers' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                "Acme\\Bar\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider",
                                "Prefix\\Acme\\Bar\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'already prefixed provider' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider",
                                "\\Prefix\\Acme\\Bar\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider",
                                "\\Prefix\\Acme\\Bar\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider with a leading backslash' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "\\Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider belonging to an excluded namespace' => [
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo",
                                "\\Acme\\Foo\\FooServiceProvider",
                                "Other\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo",
                                "\\Acme\\Foo\\FooServiceProvider",
                                "Prefix\\Other\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider named like an excluded namespace' => [
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme\Foo']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider belonging to a namespace excluded by a regex' => [
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    namespaceRegexes: ['/^Acme\\\Foo$/'],
                ),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                "Acme\\Foo"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                "Prefix\\Acme\\Foo"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'excluded provider' => [
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['Acme\Foo\FooServiceProvider']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                "Acme\\Foo\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                "Prefix\\Acme\\Foo\\BarServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'internal class as provider' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "ArrayObject",
                                "\\Random\\Randomizer"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "ArrayObject",
                                "\\Random\\Randomizer"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'exposed provider' => [
            SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Acme\Foo\FooServiceProvider']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider belonging to an exposed namespace' => [
            SymbolsConfiguration::create(
                exposedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'provider belonging to the global namespace' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\FooServiceProvider"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'single provider given as a string' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": "Acme\\Foo\\FooServiceProvider"
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": "Prefix\\Acme\\Foo\\FooServiceProvider"
                        }
                    }
                }
                JSON,
        ];

        yield 'providers given as a map' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": {
                                "foo": "Acme\\Foo\\FooServiceProvider",
                                "bar": "Acme\\Bar\\BarServiceProvider"
                            }
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": {
                                "foo": "Prefix\\Acme\\Foo\\FooServiceProvider",
                                "bar": "Prefix\\Acme\\Bar\\BarServiceProvider"
                            }
                        }
                    }
                }
                JSON,
        ];

        yield 'providers with entries that are not class names' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider",
                                null,
                                "",
                                "\\",
                                10,
                                false,
                                [
                                    "Acme\\Bar\\BarServiceProvider"
                                ],
                                {
                                    "bar": "Acme\\Bar\\BarServiceProvider"
                                }
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider",
                                null,
                                "",
                                "\\",
                                10,
                                false,
                                [
                                    "Acme\\Bar\\BarServiceProvider"
                                ],
                                {
                                    "bar": "Acme\\Bar\\BarServiceProvider"
                                }
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'providers and aliases that are neither a string, a list nor a map' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": null,
                            "aliases": 10
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "providers": null,
                            "aliases": 10
                        }
                    }
                }
                JSON,
        ];

        yield 'aliases' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Acme\\Foo\\Facades\\Foo",
                                "Acme\\Bar": "\\Acme\\Bar\\Facades\\Bar",
                                "Baz": "Prefix\\Acme\\Baz\\Facades\\Baz"
                            }
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Prefix\\Acme\\Foo\\Facades\\Foo",
                                "Acme\\Bar": "Prefix\\Acme\\Bar\\Facades\\Bar",
                                "Baz": "Prefix\\Acme\\Baz\\Facades\\Baz"
                            }
                        }
                    }
                }
                JSON,
        ];

        yield 'aliases of excluded or internal classes' => [
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme\Foo']),
                excludedClasses: SymbolRegistry::create(['Acme\Bar\Facades\Bar']),
            ),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Acme\\Foo\\Facades\\Foo",
                                "Bar": "Acme\\Bar\\Facades\\Bar",
                                "Collection": "ArrayObject",
                                "Baz": "Acme\\Baz\\Facades\\Baz"
                            }
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Acme\\Foo\\Facades\\Foo",
                                "Bar": "Acme\\Bar\\Facades\\Bar",
                                "Collection": "ArrayObject",
                                "Baz": "Prefix\\Acme\\Baz\\Facades\\Baz"
                            }
                        }
                    }
                }
                JSON,
        ];

        yield 'aliases with entries that are not class names' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Acme\\Foo\\Facades\\Foo",
                                "Bar": null,
                                "Baz": "",
                                "Qux": [
                                    "Acme\\Qux\\Facades\\Qux"
                                ]
                            }
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": {
                                "Foo": "Prefix\\Acme\\Foo\\Facades\\Foo",
                                "Bar": null,
                                "Baz": "",
                                "Qux": [
                                    "Acme\\Qux\\Facades\\Qux"
                                ]
                            }
                        }
                    }
                }
                JSON,
        ];

        yield 'aliases given as a list' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": [
                                "Acme\\Foo\\Facades\\Foo"
                            ]
                        }
                    }
                }
                JSON,
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "laravel": {
                            "aliases": [
                                "Prefix\\Acme\\Foo\\Facades\\Foo"
                            ]
                        }
                    }
                }
                JSON,
        ];

        yield 'complete Laravel configuration' => [
            SymbolsConfiguration::create(),
            <<<'JSON'
                {
                    "name": "acme/foo",
                    "extra": {
                        "branch-alias": {
                            "dev-main": "1.x-dev"
                        },
                        "laravel": {
                            "providers": [
                                "Acme\\Foo\\FooServiceProvider"
                            ],
                            "aliases": {
                                "Foo": "Acme\\Foo\\Facades\\Foo"
                            },
                            "dont-discover": [
                                "acme/bar"
                            ]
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
                        },
                        "laravel": {
                            "providers": [
                                "Prefix\\Acme\\Foo\\FooServiceProvider"
                            ],
                            "aliases": {
                                "Foo": "Prefix\\Acme\\Foo\\Facades\\Foo"
                            },
                            "dont-discover": [
                                "acme/bar"
                            ]
                        }
                    }
                }
                JSON,
        ];
    }

    private static function createInstalledJson(string $package): string
    {
        return self::encode(
            (object) ['packages' => [json_decode($package)]],
        );
    }

    private static function encode(stdClass $contents): string
    {
        return json_encode(
            $contents,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );
    }
}
