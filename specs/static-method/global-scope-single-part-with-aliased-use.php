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
        title: 'Static method call of a single-part class name imported with an aliased use statement in the global scope',
    ),

    'Static method call of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as X;

        X::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as X;
        X::main();

        PHP,

    'FQ static method call of a global class with the same name as the alias of a global class' => <<<'PHP'
        <?php

        class Foo {}
        class X {}

        use Foo as X;

        \X::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        class X {}
        use Humbug\Foo as X;
        \Humbug\X::main();

        PHP,

    'Static method call of an internal class imported with an aliased use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            use Closure as X;

            X::bind();
            ----
            <?php

            namespace Humbug;

            use Closure as X;
            X::bind();

            PHP,
    ),

    'FQ static method call of a global class with the same name as the alias of an internal class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['X', 'Humbug\X'],
        ],
        spec: <<<'PHP'
            <?php

            class X {}

            use Closure as X;

            \X::bind();
            ----
            <?php

            namespace Humbug;

            class X {}
            \class_alias('Humbug\X', 'X', \false);
            use Closure as X;
            \Humbug\X::bind();

            PHP,
    ),

    'Static method call of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as A;

            A::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as A;

            A::main();
        }

        PHP,

    'Static method call of an exposed namespaced class imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo\Bar as A;

                A::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar as A;

                A::main();
            }

            PHP,
    ),

    'Static method call of a global class imported with an aliased use statement using its original name' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            Foo::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            Foo::main();
        }

        PHP,

    'Static method call of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        use ArrayIterator as X;

        X::main();
        ----
        <?php

        namespace Humbug;

        use ArrayIterator as X;
        X::main();

        PHP,

    'Static method call of an exposed class imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo as X;

                X::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo as X;

                X::main();
            }

            PHP,
    ),

    'FQ static method call of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            \Foo::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            \Humbug\Foo::main();
        }

        PHP,

    'Static method call of a global class imported with an aliased use statement with the global classes exposed' => SpecWithConfig::create(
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
                use Foo as X;

                X::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo as X;

                X::main();
            }

            PHP,
    ),

    'FQ static method call of a global class with the same name as the alias of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            class A {}

            use Foo\Bar as A;

            \A::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            class A {}

            use Humbug\Foo\Bar as A;

            \Humbug\A::main();
        }

        PHP,

    'FQ static method call of a global class with the same name as the alias of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class A {}
            }

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo\Bar as A;

                \A::main();
            }
            ----
            <?php

            namespace Humbug {
                class A {}
            }

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar as A;

                \Humbug\A::main();
            }

            PHP,
    ),
];
