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

use Humbug\PhpScoper\SpecFramework\Config\Meta;
use Humbug\PhpScoper\SpecFramework\Config\SpecWithConfig;

return [
    'meta' => new Meta(
        title: 'Function declaration in the global scope',
    ),

    'Declaration of a function in the global scope' => <<<'PHP'
        <?php

        function foo() {}

        ----
        <?php

        namespace Humbug;

        function foo() {}

        PHP,

    'Declaration of an exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['foo'],
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            function foo() {}

            ----
            <?php

            namespace Humbug;

            function foo() {}

            PHP,
    ),

    'Declaration of a function in the global scope with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            function foo() {}

            ----
            <?php

            namespace Humbug;

            function foo() {}

            PHP,
    ),

    'Declaration of a function with typed parameters in the global scope' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace X {
            class Y {}
        }

        namespace {
            const FOO_CONST = 'foo';
            const BAR_CONST = 'foo';

            function foo(
                Foo $arg0,
                \Foo $arg1,
                Foo\Bar $arg2,
                \Foo\Bar $arg3,
                ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \X\Y $arg7,
                string $foo = FOO_CONST,
                string $bar = BAR_CONST
            ) {}
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            class Y {}
        }

        namespace Humbug {
            const FOO_CONST = 'foo';
            const BAR_CONST = 'foo';

            function foo(
                Foo $arg0,
                \Humbug\Foo $arg1,
                Foo\Bar $arg2,
                \Humbug\Foo\Bar $arg3,
                \ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \Humbug\X\Y $arg7,
                string $foo = \Humbug\FOO_CONST,
                string $bar = \Humbug\BAR_CONST
            ) {}
        }

        PHP,

    'Declaration of a function with a global constant default value in the global scope with the global classes, functions and constants exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        exposeGlobalConstants: true,
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            function foo(string $foo = FOO_CONST) {}
            ----
            <?php

            namespace Humbug;

            function foo(string $foo = \FOO_CONST) {}

            PHP,
    ),

    'Declaration of a function with parameters typed with classes imported with use statements in the global scope' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace X {
            class Y {}
        }

        namespace {
            use Foo;
            use ArrayIterator;

            function foo(
                string $arg0,
                ?string $arg1,
                ?string $arg2 = null,

                Foo $arg3,
                ?Foo $arg4,
                Foo $arg5 = null,

                \Foo $arg6,
                ?\Foo $arg7,
                \Foo $arg8 = null,

                Foo\Bar $arg9,
                ?Foo\Bar $arg10,
                Foo\Bar $arg11 = null,

                \Foo\Bar $arg7,
                ?\Foo\Bar $arg12,
                \Foo\Bar $arg13 = null,

                ArrayIterator $arg14,
                ?ArrayIterator $arg15,
                ?ArrayIterator $arg16 = null,

                \ArrayIterator $arg17,
                ?\ArrayIterator $arg18,
                \ArrayIterator $arg19 = null,

                X\Y $arg20,
                \X\Y $arg21
            ) {}
        }

        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            class Y {}
        }

        namespace Humbug {
            use Humbug\Foo;
            use ArrayIterator;

            function foo(
                string $arg0,
                ?string $arg1,
                ?string $arg2 = null,

                Foo $arg3,
                ?Foo $arg4,
                Foo $arg5 = null,

                \Humbug\Foo $arg6,
                ?\Humbug\Foo $arg7,
                \Humbug\Foo $arg8 = null,

                Foo\Bar $arg9,
                ?Foo\Bar $arg10,
                Foo\Bar $arg11 = null,

                \Humbug\Foo\Bar $arg7,
                ?\Humbug\Foo\Bar $arg12,
                \Humbug\Foo\Bar $arg13 = null,

                ArrayIterator $arg14,
                ?ArrayIterator $arg15,
                ?ArrayIterator $arg16 = null,

                \ArrayIterator $arg17,
                ?\ArrayIterator $arg18,
                \ArrayIterator $arg19 = null,

                X\Y $arg20,
                \Humbug\X\Y $arg21
            ) {}
        }

        PHP,

    'Declaration of functions with return types in the global scope with use statements and an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['X\Y'],
        expectedRecordedClasses: [
            ['X\Y', 'Humbug\X\Y'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace Foo {
                class Bar {}
            }

            namespace X {
                class Y {}
            }

            namespace {
                use Foo;
                use ArrayIterator;

                function foo(): void {}
                function foo(): self {}
                function foo(): static {}
                function foo(): never {}

                function foo(): false {}
                function foo(): true {}
                function foo(): null {}

                function foo(): bool {}
                function foo(): ?bool {}

                function foo(): int {}
                function foo(): ?int {}

                function foo(): float {}
                function foo(): ?float {}

                function foo(): string {}
                function foo(): ?string {}

                function foo(): array {}
                function foo(): ?array {}

                function foo(): iterable {}
                function foo(): ?iterable {}

                function foo(): callable {}
                function foo(): ?callable {}

                function foo(): Foo {}
                function foo(): \Foo {}
                function foo(): ?Foo {}
                function foo(): ?\Foo {}

                function foo(): ArrayIterator {}
                function foo(): \ArrayIterator {}
                function foo(): ?ArrayIterator {}
                function foo(): ?\ArrayIterator {}

                function foo(): X\Y {}
                function foo(): \X\Y {}
                function foo(): ?X\Y {}
                function foo(): ?\X\Y {}
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\Foo {
                class Bar {}
            }

            namespace Humbug\X {
                class Y {}
                \class_alias('Humbug\X\Y', 'X\Y', \false);
            }

            namespace Humbug {
                use Humbug\Foo;
                use ArrayIterator;

                function foo(): void {}
                function foo(): self {}
                function foo(): static {}
                function foo(): never {}

                function foo(): false {}
                function foo(): true {}
                function foo(): null {}

                function foo(): bool {}
                function foo(): ?bool {}

                function foo(): int {}
                function foo(): ?int {}

                function foo(): float {}
                function foo(): ?float {}

                function foo(): string {}
                function foo(): ?string {}

                function foo(): array {}
                function foo(): ?array {}

                function foo(): iterable {}
                function foo(): ?iterable {}

                function foo(): callable {}
                function foo(): ?callable {}

                function foo(): Foo {}
                function foo(): \Humbug\Foo {}
                function foo(): ?Foo {}
                function foo(): ?\Humbug\Foo {}

                function foo(): ArrayIterator {}
                function foo(): \ArrayIterator {}
                function foo(): ?ArrayIterator {}
                function foo(): ?\ArrayIterator {}

                function foo(): \Humbug\X\Y {}
                function foo(): \Humbug\X\Y {}
                function foo(): ?\Humbug\X\Y {}
                function foo(): ?\Humbug\X\Y {}
            }

            PHP,
    ),

    'Declaration of a global function in an if statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['trigger_deprecation', 'Humbug\trigger_deprecation'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                if (!function_exists('trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace A {
                trigger_deprecation();
            }

            namespace B {
                use function trigger_deprecation;

                trigger_deprecation();
            }
            ----
            <?php

            namespace Humbug {
                if (!\function_exists('Humbug\trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace Humbug\A {
                trigger_deprecation();
            }

            namespace Humbug\B {
                use function Humbug\trigger_deprecation;

                trigger_deprecation();
            }

            PHP,
    ),

    'Declaration of a global function in an if statement' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        spec: <<<'PHP'
            <?php

            namespace {
                if (!function_exists('trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace A {
                trigger_deprecation();
            }

            namespace B {
                use function trigger_deprecation;

                trigger_deprecation();
            }
            ----
            <?php

            namespace Humbug {
                if (!\function_exists('Humbug\trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace Humbug\A {
                trigger_deprecation();
            }

            namespace Humbug\B {
                use function Humbug\trigger_deprecation;

                trigger_deprecation();
            }

            PHP,
    ),

    'User defined global exposed function' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['trigger_deprecation', 'Humbug\trigger_deprecation'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                if (!function_exists('trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace A {
                trigger_deprecation();
            }

            namespace B {
                use function trigger_deprecation;

                trigger_deprecation();
            }
            ----
            <?php

            namespace Humbug {
                if (!\function_exists('Humbug\trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace Humbug\A {
                trigger_deprecation();
            }

            namespace Humbug\B {
                use function Humbug\trigger_deprecation;

                trigger_deprecation();
            }

            PHP,
    ),

    'Declaration of an excluded global function in an if statement' => SpecWithConfig::create(
        excludeFunctions: [
            'trigger_deprecation',
        ],
        expectedRecordedFunctions: [
            ['trigger_deprecation', 'Humbug\trigger_deprecation'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                if (!function_exists('trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace A {
                trigger_deprecation();
            }

            namespace B {
                use function trigger_deprecation;

                trigger_deprecation();
            }
            ----
            <?php

            namespace Humbug {
                if (!\function_exists('trigger_deprecation') && !\function_exists('Humbug\trigger_deprecation')) {
                   function trigger_deprecation() {}
                }
            }

            namespace Humbug\A {
                trigger_deprecation();
            }

            namespace Humbug\B {
                use function trigger_deprecation;

                trigger_deprecation();
            }

            PHP,
    ),

    'Declaration of an internal function in an if statement' => SpecWithConfig::create(
        excludeFunctions: ['new_php20_function'],
        expectedRecordedFunctions: [
            ['array_is_list', 'Humbug\array_is_list'],
        ],
        spec: <<<'PHP'
            <?php

            if (!function_exists('array_is_list')) {
                function array_is_list(array $array): bool {}
            }
            ----
            <?php

            namespace Humbug;

            if (!\function_exists('array_is_list') && !\function_exists('Humbug\array_is_list')) {
                function array_is_list(array $array): bool {}
            }

            PHP,
    ),

    'Declaration of an exposed global function in an if statement' => SpecWithConfig::create(
        exposeFunctions: ['foo'],
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            if (!function_exists('foo')) {
                function foo() {}
            }
            ----
            <?php

            namespace Humbug;

            if (!\function_exists('Humbug\foo')) {
                function foo() {}
            }

            PHP,
    ),

    'Declaration of an excluded global function' => SpecWithConfig::create(
        excludeFunctions: ['foo'],
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            function foo() {}
            ----
            <?php

            namespace Humbug;

            function foo() {}

            PHP,
    ),

    'Declaration of functions with return types in the global scope with use statements' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace X {
            class Y {}
        }

        namespace {
            use Foo;
            use ArrayIterator;

            function foo(): void {}
            function foo(): self {}
            function foo(): static {}
            function foo(): never {}

            function foo(): false {}
            function foo(): true {}
            function foo(): null {}

            function foo(): bool {}
            function foo(): ?bool {}

            function foo(): int {}
            function foo(): ?int {}

            function foo(): float {}
            function foo(): ?float {}

            function foo(): string {}
            function foo(): ?string {}

            function foo(): array {}
            function foo(): ?array {}

            function foo(): iterable {}
            function foo(): ?iterable {}

            function foo(): callable {}
            function foo(): ?callable {}

            function foo(): Foo {}
            function foo(): \Foo {}
            function foo(): ?Foo {}
            function foo(): ?\Foo {}

            function foo(): ArrayIterator {}
            function foo(): \ArrayIterator {}
            function foo(): ?ArrayIterator {}
            function foo(): ?\ArrayIterator {}

            function foo(): X\Y {}
            function foo(): \X\Y {}
            function foo(): ?X\Y {}
            function foo(): ?\X\Y {}
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            class Y {}
        }

        namespace Humbug {
            use Humbug\Foo;
            use ArrayIterator;

            function foo(): void {}
            function foo(): self {}
            function foo(): static {}
            function foo(): never {}

            function foo(): false {}
            function foo(): true {}
            function foo(): null {}

            function foo(): bool {}
            function foo(): ?bool {}

            function foo(): int {}
            function foo(): ?int {}

            function foo(): float {}
            function foo(): ?float {}

            function foo(): string {}
            function foo(): ?string {}

            function foo(): array {}
            function foo(): ?array {}

            function foo(): iterable {}
            function foo(): ?iterable {}

            function foo(): callable {}
            function foo(): ?callable {}

            function foo(): Foo {}
            function foo(): \Humbug\Foo {}
            function foo(): ?Foo {}
            function foo(): ?\Humbug\Foo {}

            function foo(): ArrayIterator {}
            function foo(): \ArrayIterator {}
            function foo(): ?ArrayIterator {}
            function foo(): ?\ArrayIterator {}

            function foo(): X\Y {}
            function foo(): \Humbug\X\Y {}
            function foo(): ?X\Y {}
            function foo(): ?\Humbug\X\Y {}
        }

        PHP,
];
