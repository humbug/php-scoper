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
        title: 'Function declaration in a namespace',
    ),

    'Declaration of a function in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        function foo() {}

        ----
        <?php

        namespace Humbug\Acme;

        function foo() {}

        PHP,

    'Declaration of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo() {}

            ----
            <?php

            namespace Humbug\Acme;

            function foo() {}

            PHP,
    ),

    'Declaration of a function with typed parameters in a namespace with an exposed namespaced class' => SpecWithConfig::create(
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

            namespace Pi\Foo {
                class Bar {}
            }

            namespace Pi\X {
                class Y {}
            }

            namespace Pi {
                class Foo {}
                class ArrayIterator {}

                function foo(
                    Foo $arg0 = null,
                    \Foo $arg1,
                    Foo\Bar $arg2,
                    \Foo\Bar $arg3,
                    ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    X\Y $arg6,
                    \X\Y $arg7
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
                \class_alias('Humbug\X\Y', 'X\Y', \false);
            }

            namespace Humbug\Pi\Foo {
                class Bar {}
            }

            namespace Humbug\Pi\X {
                class Y {}
            }

            namespace Humbug\Pi {
                class Foo {}
                class ArrayIterator {}

                function foo(
                    Foo $arg0 = null,
                    \Humbug\Foo $arg1,
                    Foo\Bar $arg2,
                    \Humbug\Foo\Bar $arg3,
                    ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    X\Y $arg6,
                    \Humbug\X\Y $arg7
                ) {}
            }

            PHP,
    ),

    'Declaration of a function with parameters typed with classes imported with use statements in a namespace with an exposed namespaced class' => SpecWithConfig::create(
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

            namespace Pi\X {
                class Y {}
            }

            namespace Pi {
                use Foo;
                use Foo\Bar;
                use ArrayIterator;
                use X\Y;

                function foo(
                    Foo $arg0,
                    \Foo $arg1,
                    Foo\Bar $arg2,
                    \Foo\Bar $arg3,
                    ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    X\Y $arg6,
                    \X\Y $arg7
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
                \class_alias('Humbug\X\Y', 'X\Y', \false);
            }

            namespace Humbug\Pi\X {
                class Y {}
            }

            namespace Humbug\Pi {
                use Humbug\Foo;
                use Humbug\Foo\Bar;
                use ArrayIterator;
                use Humbug\X\Y;

                function foo(
                    Foo $arg0,
                    \Humbug\Foo $arg1,
                    Foo\Bar $arg2,
                    \Humbug\Foo\Bar $arg3,
                    ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    X\Y $arg6,
                    \Humbug\X\Y $arg7
                ) {}
            }

            PHP,
    ),

    'Declaration of a function of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['/^Pi.*$/'],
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

            namespace Pi\Foo {
                class Bar {}
            }

            namespace Pi\X {
                class Y {}
            }

            namespace Pi {
                class Foo {}
                class ArrayIterator {}

                function foo(
                    Foo $arg0 = null,
                    \Foo $arg1,
                    Foo\Bar $arg2,
                    \Foo\Bar $arg3,
                    ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    X\Y $arg6,
                    \X\Y $arg7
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

            namespace Pi\Foo {
                class Bar {}
            }

            namespace Pi\X {
                class Y {}
            }

            namespace Pi {
                class Foo {}
                class ArrayIterator {}

                function foo(
                    \Pi\Foo $arg0 = null,
                    \Humbug\Foo $arg1,
                    \Pi\Foo\Bar $arg2,
                    \Humbug\Foo\Bar $arg3,
                    \Pi\ArrayIterator $arg4,
                    \ArrayIterator $arg5,
                    \Pi\X\Y $arg6,
                    \Humbug\X\Y $arg7
                ) {}
            }

            PHP,
    ),

    'Declaration of functions with return types in a namespace with use statements and an exposed namespaced class' => SpecWithConfig::create(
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

            namespace Pi {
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

            namespace Humbug\Pi {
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
    ),

    'Declaration of a function of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo() {}

            ----
            <?php

            namespace Humbug\Acme;

            function foo() {}

            PHP,
    ),

    'Declaration of an exposed namespaced function in an if statement' => SpecWithConfig::create(
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            if (!function_exists('Acme\foo')) {
                function foo() {}
            }
            ----
            <?php

            namespace Humbug\Acme;

            if (!function_exists('Humbug\Acme\foo')) {
                function foo() {}
            }

            PHP,
    ),

    'Declaration of functions with return types in a namespace with use statements' => <<<'PHP'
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

        namespace Pi {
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

        namespace Humbug\Pi {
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

    'Declaration of a function with typed parameters in a namespace' => <<<'PHP'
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

        namespace Pi\Foo {
            class Bar {}
        }

        namespace Pi\X {
            class Y {}
        }

        namespace Pi {
            class Foo {}
            class ArrayIterator {}

            function foo(
                Foo $arg0 = null,
                \Foo $arg1,
                Foo\Bar $arg2,
                \Foo\Bar $arg3,
                ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \X\Y $arg7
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

        namespace Humbug\Pi\Foo {
            class Bar {}
        }

        namespace Humbug\Pi\X {
            class Y {}
        }

        namespace Humbug\Pi {
            class Foo {}
            class ArrayIterator {}

            function foo(
                Foo $arg0 = null,
                \Humbug\Foo $arg1,
                Foo\Bar $arg2,
                \Humbug\Foo\Bar $arg3,
                ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \Humbug\X\Y $arg7
            ) {}
        }

        PHP,

    'Declaration of a function with parameters typed with classes imported with use statements in a namespace' => <<<'PHP'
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

        namespace Pi\X {
            class Y {}
        }

        namespace Pi {
            use Foo;
            use Foo\Bar;
            use ArrayIterator;
            use X\Y;

            function foo(
                Foo $arg0,
                \Foo $arg1,
                Foo\Bar $arg2,
                \Foo\Bar $arg3,
                ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \X\Y $arg7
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

        namespace Humbug\Pi\X {
            class Y {}
        }

        namespace Humbug\Pi {
            use Humbug\Foo;
            use Humbug\Foo\Bar;
            use ArrayIterator;
            use Humbug\X\Y;

            function foo(
                Foo $arg0,
                \Humbug\Foo $arg1,
                Foo\Bar $arg2,
                \Humbug\Foo\Bar $arg3,
                ArrayIterator $arg4,
                \ArrayIterator $arg5,
                X\Y $arg6,
                \Humbug\X\Y $arg7
            ) {}
        }

        PHP,
];
