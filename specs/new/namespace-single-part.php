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
        title: 'New expression of a single-part class name in a namespace',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'New expression of a class of the current namespace' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            new Foo();
            ----
            <?php

            namespace Humbug\A;

            class Foo {}

            new Foo();

            PHP,
    ),

    'FQ new expression of a global class' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace A {
                new \Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\A {
                new \Humbug\Foo();
            }

            PHP,
    ),

    'New expression of a class of the current namespace with the same name as an internal class' => <<<'PHP'
        <?php

        namespace A;

        new ArrayIterator();
        ----
        <?php

        namespace Humbug\A;

        new ArrayIterator();

        PHP,

    'New expression of an exposed class of the current namespace' => SpecWithConfig::create(
        exposeClasses: ['A\Foo'],
        expectedRecordedClasses: [
            ['A\Foo', 'Humbug\A\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            new Foo();
            ----
            <?php

            namespace Humbug\A;

            class Foo {}
            \class_alias('Humbug\A\Foo', 'A\Foo', \false);

            new Foo();

            PHP,
    ),

    'FQ new expression of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace A {
                new \Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                new \Humbug\Foo();
            }

            PHP,
    ),

    'FQ new expression of a global class with the global classes exposed' => SpecWithConfig::create(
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
                new \Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                new \Humbug\Foo();
            }

            PHP,
    ),

    'New expression of a class of an excluded current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A'],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            new Foo();
            ----
            <?php

            namespace A;

            class Foo {}

            new \A\Foo();

            PHP,
    ),

    'FQ new expression of an internal class' => <<<'PHP'
        <?php

        namespace A;

        new \ArrayIterator();
        ----
        <?php

        namespace Humbug\A;

        new \ArrayIterator();

        PHP,

    'New expression of an internal class of the current namespace' => <<<'PHP'
        <?php

        namespace Random;

        new Randomizer();
        ----
        <?php

        namespace Humbug\Random;

        new \Random\Randomizer();

        PHP,

    'New expression of an excluded class of the current namespace' => SpecWithConfig::create(
        excludeClasses: ['A\Foo'],
        spec: <<<'PHP'
            <?php

            namespace A;

            new Foo();
            ----
            <?php

            namespace Humbug\A;

            new \A\Foo();

            PHP,
    ),
];
