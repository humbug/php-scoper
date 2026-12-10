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
use function Humbug\PhpScoper\create_parser;

/**
 * @internal
 */
#[CoversClass(ExcludedFunctionExistsEnricher::class)]
final class ExcludedFunctionExistsEnricherTest extends TestCase
{
    #[DataProvider('ifConditionProvider')]
    public function test_it_adds_the_prefixed_function_exists_check_to_an_if_condition_checking_an_excluded_function_does_not_exist(
        string $condition,
        string $expected,
    ): void {
        $actual = self::createScoper()->scope(
            'src/polyfill.php',
            <<<PHP
                <?php

                if ({$condition}) {
                }

                PHP,
        );

        self::assertSame(
            <<<PHP
                <?php

                namespace Humbug;

                if ({$expected}) {
                }

                PHP,
            $actual,
        );
    }

    public static function ifConditionProvider(): iterable
    {
        yield 'negated check' => [
            'condition' => "!function_exists('new_php20_function')",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'identical comparison to false' => [
            'condition' => "false === function_exists('new_php20_function')",
            'expected' => "\\false === \\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'reversed identical comparison to false' => [
            'condition' => "function_exists('new_php20_function') === false",
            'expected' => "\\function_exists('new_php20_function') === \\false && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'equal comparison to false' => [
            'condition' => "false == function_exists('new_php20_function')",
            'expected' => "\\false == \\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'identical comparison to an uppercase false' => [
            'condition' => "FALSE === function_exists('new_php20_function')",
            'expected' => "\\FALSE === \\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'not identical comparison to true' => [
            'condition' => "true !== function_exists('new_php20_function')",
            'expected' => "\\true !== \\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'reversed not equal comparison to true' => [
            'condition' => "function_exists('new_php20_function') != true",
            'expected' => "\\function_exists('new_php20_function') != \\true && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'negated check with a leading backslash in the function name' => [
            'condition' => "!function_exists('\\new_php20_function')",
            'expected' => "!\\function_exists('\\new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'negated check on the right of an && condition' => [
            'condition' => "PHP_VERSION_ID < 80000 && !function_exists('new_php20_function')",
            'expected' => "\\PHP_VERSION_ID < 80000 && (!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function'))",
        ];

        yield 'negated check on the right of an || condition' => [
            'condition' => "PHP_VERSION_ID < 80000 || !function_exists('new_php20_function')",
            'expected' => "\\PHP_VERSION_ID < 80000 || !\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'negated check on the left of a chain of && conditions' => [
            'condition' => "!function_exists('new_php20_function') && PHP_VERSION_ID < 80000 && PHP_OS_FAMILY === 'Linux'",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function') && \\PHP_VERSION_ID < 80000 && \\PHP_OS_FAMILY === 'Linux'",
        ];

        yield 'negated check on the left of an and condition' => [
            'condition' => "!function_exists('new_php20_function') and PHP_VERSION_ID < 80000",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function') and \\PHP_VERSION_ID < 80000",
        ];

        yield 'negated check on the right of an or condition' => [
            'condition' => "PHP_VERSION_ID < 80000 or !function_exists('new_php20_function')",
            'expected' => "\\PHP_VERSION_ID < 80000 or !\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function')",
        ];

        yield 'negated checks of two excluded functions' => [
            'condition' => "!function_exists('new_php20_function') && !function_exists('other_php20_function')",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function') && (!\\function_exists('other_php20_function') && !\\function_exists('Humbug\\other_php20_function'))",
        ];

        yield 'negated check also calling is_callable() on the prefixed function' => [
            'condition' => "!function_exists('new_php20_function') && !is_callable('Humbug\\new_php20_function')",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\new_php20_function') && !\\is_callable('Humbug\\new_php20_function')",
        ];

        yield 'negated check already checking the prefixed function with a different case' => [
            'condition' => "!function_exists('new_php20_function') && !function_exists('Humbug\\New_Php20_Function')",
            'expected' => "!\\function_exists('new_php20_function') && !\\function_exists('Humbug\\New_Php20_Function')",
        ];

        yield 'check without a negation' => [
            'condition' => "function_exists('new_php20_function')",
            'expected' => "\\function_exists('new_php20_function')",
        ];

        yield 'identical comparison to true' => [
            'condition' => "true === function_exists('new_php20_function')",
            'expected' => "\\true === \\function_exists('new_php20_function')",
        ];

        yield 'reversed equal comparison to true' => [
            'condition' => "function_exists('new_php20_function') == true",
            'expected' => "\\function_exists('new_php20_function') == \\true",
        ];

        yield 'not identical comparison to false' => [
            'condition' => "false !== function_exists('new_php20_function')",
            'expected' => "\\false !== \\function_exists('new_php20_function')",
        ];

        yield 'identical comparison to another constant' => [
            'condition' => "PHP_EOL === function_exists('new_php20_function')",
            'expected' => "\\PHP_EOL === \\function_exists('new_php20_function')",
        ];

        yield 'check in a negated && condition' => [
            'condition' => "!(function_exists('new_php20_function') && PHP_VERSION_ID < 80000)",
            'expected' => "!(\\function_exists('new_php20_function') && \\PHP_VERSION_ID < 80000)",
        ];
    }

    public function test_it_adds_the_prefixed_function_exists_check_to_an_elseif_condition(): void
    {
        $actual = self::createScoper()->scope(
            'src/polyfill.php',
            <<<'PHP'
                <?php

                if (PHP_VERSION_ID > 90000) {
                } elseif (!function_exists('new_php20_function')) {
                }

                PHP,
        );

        self::assertSame(
            <<<'PHP'
                <?php

                namespace Humbug;

                if (\PHP_VERSION_ID > 90000) {
                } elseif (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
                }

                PHP,
            $actual,
        );
    }

    public function test_it_does_not_add_the_prefixed_function_exists_check_outside_of_a_condition(): void
    {
        $actual = self::createScoper()->scope(
            'src/polyfill.php',
            <<<'PHP'
                <?php

                $missing = !function_exists('new_php20_function');

                PHP,
        );

        self::assertSame(
            <<<'PHP'
                <?php

                namespace Humbug;

                $missing = !\function_exists('new_php20_function');

                PHP,
            $actual,
        );
    }

    private static function createScoper(): PhpScoper
    {
        $symbolsConfiguration = SymbolsConfiguration::create(
            exposeGlobalConstants: false,
            exposeGlobalClasses: false,
            exposeGlobalFunctions: false,
            excludedFunctions: SymbolRegistry::create(['new_php20_function', 'other_php20_function']),
        );

        return new PhpScoper(
            parser: create_parser(),
            decoratedScoper: new FakeScoper(),
            traverserFactory: new TraverserFactory(
                new ConfigurationSymbolReflector(
                    InternalSymbolReflector::createWithPhpStormStubs()->withAdditionalSymbols(
                        SymbolRegistry::create(),
                        $symbolsConfiguration->getExcludedFunctions(),
                        SymbolRegistry::createForConstants(),
                    ),
                    $symbolsConfiguration,
                ),
                'Humbug',
                new SymbolRecorder(),
                cloneStatements: false,
            ),
            printer: new StandardPrinter(new Standard()),
        );
    }
}
