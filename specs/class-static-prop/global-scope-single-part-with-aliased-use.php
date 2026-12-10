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
        title: 'Static property fetch of a single-part class name imported with an aliased use statement in the global scope',
    ),

    'Static property fetch of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as X;

        X::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as X;
        X::$mainStaticProp;

        PHP,

    'FQ static property fetch of a global class whose name is the same as the alias of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}
        class X {}

        use Foo as X;

        \X::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        class X {}
        use Humbug\Foo as X;
        \Humbug\X::$mainStaticProp;

        PHP,

    'Static property fetch of an internal global class imported with an aliased use statement' => <<<'PHP'
        <?php

        use Reflector as X;

        X::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        use Reflector as X;
        X::$mainStaticProp;

        PHP,

    'FQ static property fetch of a global class whose name is the same as the alias of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        class X {}

        use Reflector as X;

        \X::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        class X {}
        use Reflector as X;
        \Humbug\X::$mainStaticProp;

        PHP,

    'Static property fetch of an exposed global class imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo as X;

            X::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            use Humbug\Foo as X;
            X::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of a global class whose name is the same as the alias of an exposed class imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            class X {}

            use Foo as X;

            \X::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            class X {}
            use Humbug\Foo as X;
            \Humbug\X::$mainStaticProp;

            PHP,
    ),

    'Static property fetch of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as X;

            X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as X;

            X::$mainStaticProp;
        }

        PHP,

    'Static property fetch of a global class imported with an aliased use statement using its original name' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            Foo::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            Foo::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an exposed namespaced class imported with an aliased use statement' => SpecWithConfig::create(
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

                A::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar as A;

                A::$mainStaticProp;
            }

            PHP,
    ),

    'FQ static property fetch of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            \Foo::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            \Humbug\Foo::$mainStaticProp;
        }

        PHP,

    'FQ static property fetch of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        use Reflector as X;

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        use Reflector as X;
        \Reflector::$mainStaticProp;

        PHP,

    'FQ static property fetch of an exposed class imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo as X;

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            use Humbug\Foo as X;
            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),
];
