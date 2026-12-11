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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(BladeUseDirectivePrefixer::class)]
#[CoversClass(BladeSymbolPrefixer::class)]
final class BladeUseDirectivePrefixerTest extends TestCase
{
    /**
     * @param list<string> $expectedAliases
     */
    #[DataProvider('argumentsProvider')]
    public function test_it_prefixes_the_imported_symbol_and_finds_its_alias(
        string $arguments,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
        array $expectedAliases,
    ): void {
        $prefixer = new BladeUseDirectivePrefixer(
            new BladeSymbolPrefixer(
                'Humbug',
                BladeSymbolReflectorFactory::create($symbolsConfiguration),
            ),
        );

        $actual = $prefixer->prefix($arguments);
        $actualAliases = BladeUseDirectivePrefixer::findImportedAliases($arguments);

        self::assertSame($expected, $actual);
        self::assertSame($expectedAliases, $actualAliases);
    }

    public static function argumentsProvider(): iterable
    {
        yield 'class' => [
            'arguments' => <<<'BLADE'
                ('App\Models\Post')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Humbug\App\Models\Post')
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'class in double quotes' => [
            'arguments' => <<<'BLADE'
                ("App\Models\Post")
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ("Humbug\App\Models\Post")
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'class without quotes' => [
            'arguments' => <<<'BLADE'
                (App\Models\Post)
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                (Humbug\App\Models\Post)
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'class with a leading namespace separator and spaces' => [
            'arguments' => <<<'BLADE'
                ( '\App\Models\Post' )
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ( '\Humbug\App\Models\Post' )
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'class with an alias' => [
            'arguments' => <<<'BLADE'
                ('App\Models\Post', 'Article')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Humbug\App\Models\Post', 'Article')
                BLADE,
            'expectedAliases' => ['article'],
        ];

        yield 'function' => [
            'arguments' => <<<'BLADE'
                ('function App\Support\format_price')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('function Humbug\App\Support\format_price')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'constant' => [
            'arguments' => <<<'BLADE'
                ('const App\Support\TAX_RATE')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('const Humbug\App\Support\TAX_RATE')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'class of which the name starts with a modifier' => [
            'arguments' => <<<'BLADE'
                ('constants\Tax')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Humbug\constants\Tax')
                BLADE,
            'expectedAliases' => ['tax'],
        ];

        yield 'group of classes' => [
            'arguments' => <<<'BLADE'
                ('App\Models\{Post, User as Author}')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Humbug\App\Models\{Post, User as Author}')
                BLADE,
            'expectedAliases' => ['post', 'author'],
        ];

        yield 'group of functions' => [
            'arguments' => <<<'BLADE'
                ('function App\Support\{format_price, format_date}')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('function Humbug\App\Support\{format_price, format_date}')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'class of the global namespace' => [
            'arguments' => <<<'BLADE'
                ('Str')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Str')
                BLADE,
            'expectedAliases' => ['str'],
        ];

        yield 'already prefixed class' => [
            'arguments' => <<<'BLADE'
                ('Humbug\App\Models\Post')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ('Humbug\App\Models\Post')
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'excluded class' => [
            'arguments' => <<<'BLADE'
                ('App\Models\Post')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Models\Post']),
            ),
            'expected' => <<<'BLADE'
                ('App\Models\Post')
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'class of an excluded namespace' => [
            'arguments' => <<<'BLADE'
                ('App\Models\Post')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['App']),
            ),
            'expected' => <<<'BLADE'
                ('App\Models\Post')
                BLADE,
            'expectedAliases' => ['post'],
        ];

        yield 'function with the name of an excluded class' => [
            'arguments' => <<<'BLADE'
                ('function App\Support\format_price')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Support\format_price']),
            ),
            'expected' => <<<'BLADE'
                ('function Humbug\App\Support\format_price')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'excluded function' => [
            'arguments' => <<<'BLADE'
                ('function App\Support\format_price')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedFunctions: SymbolRegistry::create(['App\Support\format_price']),
            ),
            'expected' => <<<'BLADE'
                ('function App\Support\format_price')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'excluded constant' => [
            'arguments' => <<<'BLADE'
                ('const App\Support\TAX_RATE')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedConstants: SymbolRegistry::createForConstants(['App\Support\TAX_RATE']),
            ),
            'expected' => <<<'BLADE'
                ('const App\Support\TAX_RATE')
                BLADE,
            'expectedAliases' => [],
        ];

        yield 'group of an excluded namespace' => [
            'arguments' => <<<'BLADE'
                ('App\Models\{Post, User}')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['App\Models']),
            ),
            'expected' => <<<'BLADE'
                ('App\Models\{Post, User}')
                BLADE,
            'expectedAliases' => ['post', 'user'],
        ];

        yield 'group with an excluded class' => [
            'arguments' => <<<'BLADE'
                ('App\Models\{Post, User}')
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Models\User']),
            ),
            'expected' => <<<'BLADE'
                ('App\Models\{Post, User}')
                BLADE,
            'expectedAliases' => ['post', 'user'],
        ];

        yield 'expression which is not a name' => [
            'arguments' => <<<'BLADE'
                ($class)
                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                ($class)
                BLADE,
            'expectedAliases' => [],
        ];
    }
}
