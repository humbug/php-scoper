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
        title: 'Static method call of a single-part class name imported with a use statement in the global scope',
    ),

    'Static method call of a global class imported with a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        Foo::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        Foo::main();

        PHP,

    'FQ static method call of a global class imported with a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        \Foo::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        \Humbug\Foo::main();

        PHP,

    'Static method call of an internal class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            use Closure;

            Closure::bind();
            ----
            <?php

            namespace Humbug;

            use Closure;
            Closure::bind();

            PHP,
    ),

    'FQ static method call of an internal class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            use Closure;

            \Closure::bind();
            ----
            <?php

            namespace Humbug;

            use Closure;
            \Closure::bind();

            PHP,
    ),

    'Static method call of a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar;

            Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar;

            Bar::main();
        }

        PHP,

    'Static method call of an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo\Bar;

                Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar;

                Bar::main();
            }

            PHP,
    ),

    'Static method call of an internal class imported with a use statement' => <<<'PHP'
        <?php

        use ArrayIterator;

        ArrayIterator::main();
        ----
        <?php

        namespace Humbug;

        use ArrayIterator;
        ArrayIterator::main();

        PHP,

    'FQ static method call of an internal class imported with a use statement' => <<<'PHP'
        <?php

        use ArrayIterator;

        \ArrayIterator::main();
        ----
        <?php

        namespace Humbug;

        use ArrayIterator;
        \ArrayIterator::main();

        PHP,

    'Static method call of an exposed class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo;

                Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo;

                Foo::main();
            }

            PHP,
    ),

    'FQ static method call of an exposed class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo;

                \Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo;

                \Humbug\Foo::main();
            }

            PHP,
    ),

    'Static method call of a global class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo;

                Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo;

                Foo::main();
            }

            PHP,
    ),

    'FQ static method call of a global class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo;

                \Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo;

                \Humbug\Foo::main();
            }

            PHP,
    ),

    'FQ static method call of a global class with the same name as a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            class Bar {}

            use Foo\Bar;

            \Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            class Bar {}

            use Humbug\Foo\Bar;

            \Humbug\Bar::main();
        }

        PHP,

    'FQ static method call of a global class with the same name as an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                class Bar {}

                use Foo\Bar;

                \Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                class Bar {}

                use Humbug\Foo\Bar;

                \Humbug\Bar::main();
            }

            PHP,
    ),
];
