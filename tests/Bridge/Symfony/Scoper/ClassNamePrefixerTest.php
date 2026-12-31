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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function strlen;

/**
 * @internal
 */
#[CoversClass(ClassNamePrefixer::class)]
#[CoversClass(TextView::class)]
final class ClassNamePrefixerTest extends TestCase
{
    #[DataProvider('textProvider')]
    public function test_it_prefixes_the_names_of_a_text(
        string $contents,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
    ): void {
        $prefixer = self::createPrefixer($symbolsConfiguration);

        $actual = $prefixer->prefix(
            $contents,
            [TextView::create($contents, 0, strlen($contents))],
        );

        self::assertSame($expected, $actual);
    }

    public static function textProvider(): iterable
    {
        yield 'class-like names' => [
            'App\Foo App\Bar\Baz',
            SymbolsConfiguration::create(),
            'Humbug\App\Foo Humbug\App\Bar\Baz',
        ];

        yield 'leading backslash' => [
            '\App\Foo',
            SymbolsConfiguration::create(),
            '\Humbug\App\Foo',
        ];

        yield 'namespaces' => [
            'App\ \App\Sub\\',
            SymbolsConfiguration::create(),
            'Humbug\App\ \Humbug\App\Sub\\',
        ];

        yield 'wildcards' => [
            'App\* App\Sub\* App\Foo*',
            SymbolsConfiguration::create(),
            'Humbug\App\* Humbug\App\Sub\* Humbug\App\Foo*',
        ];

        yield 'global names' => [
            'Foo \Foo Foo\\',
            SymbolsConfiguration::create(),
            'Foo \Foo Humbug\Foo\\',
        ];

        yield 'Unicode names' => [
            'Éa\Été',
            SymbolsConfiguration::create(),
            'Humbug\Éa\Été',
        ];

        yield 'names next to punctuation' => [
            '@App\Foo ?App\Foo|null (App\Foo) [App\Foo,App\Foo] %App\Foo% {App\Foo}',
            SymbolsConfiguration::create(),
            '@Humbug\App\Foo ?Humbug\App\Foo|null (Humbug\App\Foo) [Humbug\App\Foo,Humbug\App\Foo] %Humbug\App\Foo% {Humbug\App\Foo}',
        ];

        yield 'members of a class' => [
            'App\Foo::bar App\Foo->bar App\Foo::class App\foo() App\Foo[]',
            SymbolsConfiguration::create(),
            'Humbug\App\Foo::bar Humbug\App\Foo->bar Humbug\App\Foo::class Humbug\App\foo() Humbug\App\Foo[]',
        ];

        yield 'names after a colon or a dot' => [
            'service:App\Foo .locator.App\Foo',
            SymbolsConfiguration::create(),
            'service:Humbug\App\Foo .locator.Humbug\App\Foo',
        ];

        yield 'names inside a longer text' => [
            'C:\App\Foo path/App\Foo $App\Foo #App\Foo 1App\Foo App\1Foo App\Foo/id',
            SymbolsConfiguration::create(),
            'C:\App\Foo path/App\Foo $App\Foo #App\Foo 1App\Foo App\1Foo App\Foo/id',
        ];

        yield 'escaped separators outside of a string' => [
            'App\\\Foo',
            SymbolsConfiguration::create(),
            'App\\\Foo',
        ];

        yield 'escaped separators between two strings' => [
            "service('app.') ~ App\\\\Foo ~ service('.app')",
            SymbolsConfiguration::create(),
            "service('app.') ~ App\\\\Foo ~ service('.app')",
        ];

        yield 'strings of an expression' => [
            'service(\'App\\\Foo\') ~ constant("App\\\Foo::BAR")',
            SymbolsConfiguration::create(),
            'service(\'Humbug\\\App\\\Foo\') ~ constant("Humbug\\\App\\\Foo::BAR")',
        ];

        yield 'string of an expression after an apostrophe' => [
            'the user\'s service(\'App\\\Foo\')',
            SymbolsConfiguration::create(),
            'the user\'s service(\'Humbug\\\App\\\Foo\')',
        ];

        yield 'names already prefixed' => [
            'Humbug\App\Foo \Humbug\App\Foo HumbugApp\Foo',
            SymbolsConfiguration::create(),
            'Humbug\App\Foo \Humbug\App\Foo Humbug\HumbugApp\Foo',
        ];

        yield 'internal symbols' => [
            'new Random\Randomizer()',
            SymbolsConfiguration::create(),
            'new Random\Randomizer()',
        ];

        yield 'excluded namespace' => [
            'Acme\Foo Acme\Sub\ Acme\* AcmeBundle\Foo',
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            'Acme\Foo Acme\Sub\ Acme\* Humbug\AcmeBundle\Foo',
        ];

        yield 'excluded class' => [
            'Acme\Foo Acme\Bar',
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['Acme\Foo']),
            ),
            'Acme\Foo Humbug\Acme\Bar',
        ];

        yield 'excluded function' => [
            'Acme\foo() Acme\bar()',
            SymbolsConfiguration::create(
                excludedFunctions: SymbolRegistry::create(['Acme\foo']),
            ),
            'Acme\foo() Humbug\Acme\bar()',
        ];

        yield 'excluded constant' => [
            'Acme\FOO Acme\BAR',
            SymbolsConfiguration::create(
                excludedConstants: SymbolRegistry::createForConstants(['Acme\FOO']),
            ),
            'Acme\FOO Humbug\Acme\BAR',
        ];

        yield 'exposed class' => [
            'Acme\Foo',
            SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Acme\Foo']),
            ),
            'Humbug\Acme\Foo',
        ];

        yield 'text that is not valid UTF-8' => [
            "App\\Foo \xE9",
            SymbolsConfiguration::create(),
            "App\\Foo \xE9",
        ];

        yield 'empty text' => [
            '',
            SymbolsConfiguration::create(),
            '',
        ];
    }

    public function test_it_only_prefixes_the_names_of_the_given_texts(): void
    {
        $contents = 'App\Foo App\Bar App\Baz';

        $actual = self::createPrefixer()->prefix(
            $contents,
            [
                TextView::create($contents, 16, 23),
                TextView::create($contents, 0, 7),
            ],
        );

        self::assertSame('Humbug\App\Foo App\Bar Humbug\App\Baz', $actual);
    }

    public function test_it_writes_the_prefix_as_the_text_is_escaped(): void
    {
        $contents = '"\x41pp\\\Foo"';

        $actual = self::createPrefixer(prefix: 'Humbug\Scoped')->prefix(
            $contents,
            [
                TextView::create($contents, 1, 11)->decode(
                    '/(\\\x41|\\\\\\\)/',
                    static fn (string $escape) => '\x41' === $escape ? 'A' : '\\',
                    2,
                ),
            ],
        );

        self::assertSame('"Humbug\\\Scoped\\\\\x41pp\\\Foo"', $actual);
    }

    private static function createPrefixer(
        ?SymbolsConfiguration $symbolsConfiguration = null,
        string $prefix = 'Humbug',
    ): ClassNamePrefixer {
        return new ClassNamePrefixer(
            $prefix,
            (new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createWithPhpStormStubs()))
                ->create($symbolsConfiguration ?? SymbolsConfiguration::create()),
        );
    }
}
