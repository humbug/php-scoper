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
        title: 'Static property fetch of a single-part class name in a namespace',
    ),

    'Static property fetch of a class of the current namespace' => <<<'PHP'
        <?php

        namespace X;

        class Command {}

        Command::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        class Command {}

        Command::$mainStaticProp;

        PHP,

    'FQ static property fetch of a global class' => <<<'PHP'
        <?php

        namespace {
            class Command {}
        }

        namespace X {
            \Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Command {}
        }

        namespace Humbug\X {
            \Humbug\Command::$mainStaticProp;
        }

        PHP,

    'Static property fetch of a class of the current namespace with the same short name as an internal class' => <<<'PHP'
        <?php

        namespace X;

        Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        Reflector::$mainStaticProp;

        PHP,

    'FQ static property fetch of an internal global class' => <<<'PHP'
        <?php

        namespace X;

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        \Reflector::$mainStaticProp;

        PHP,

    'Static property fetch of a class of the current namespace with the same short name as an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),

    'Static property fetch of an exposed class of the current namespace' => SpecWithConfig::create(
        exposeClasses: ['A\Foo'],
        expectedRecordedClasses: [
            ['A\Foo', 'Humbug\A\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\A;

            class Foo {}
            \class_alias('Humbug\A\Foo', 'A\Foo', \false);

            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace A {
                \Foo::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                \Humbug\Foo::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a class of an excluded current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A'],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            Foo::$mainStaticProp;
            ----
            <?php

            namespace A;

            class Foo {}

            \A\Foo::$mainStaticProp;

            PHP,
    ),
];
