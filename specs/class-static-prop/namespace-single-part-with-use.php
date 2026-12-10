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
        title: 'Static property fetch of a single-part class name imported with a use statement in a namespace',
    ),

    'Static property fetch of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace X {
            use Foo;

            Foo::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\X {
            use Humbug\Foo;

            Foo::$mainStaticProp;
        }

        PHP,

    'FQ static property fetch of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Command {}
        }

        namespace X {
            use Command;

            \Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Command {}
        }

        namespace Humbug\X {
            use Humbug\Command;

            \Humbug\Command::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an internal global class imported with a use statement' => <<<'PHP'
        <?php

        namespace X;

        use Reflector;

        Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        use Reflector;

        Reflector::$mainStaticProp;

        PHP,

    'FQ static property fetch of an internal global class imported with a use statement' => <<<'PHP'
        <?php

        namespace X;

        use Reflector;

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        use Reflector;

        \Reflector::$mainStaticProp;

        PHP,

    'Static property fetch of an exposed global class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Foo;

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Foo;

            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of an exposed global class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Foo;

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Foo;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),

    'Static property fetch of a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo\Bar;

            Bar::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo\Bar;

            Bar::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace A {
                use Foo\Bar;

                Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo\Bar;

                Bar::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a class of an excluded namespace imported with a use statement' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace A {
                use Foo\Bar;

                Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug\A {
                use Foo\Bar;

                Bar::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of an internal namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use Random\Randomizer;

        Randomizer::$mainStaticProp;
        ----
        <?php

        namespace Humbug\A;

        use Random\Randomizer;

        Randomizer::$mainStaticProp;

        PHP,
];
