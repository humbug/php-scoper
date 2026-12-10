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
        title: 'Class constant fetch of a single-part class name in a namespace',
    ),

    'Class constant fetch of a class of the current namespace' => <<<'PHP'
        <?php

        namespace X;

        class Command {}

        Command::MAIN_CONST;
        ----
        <?php

        namespace Humbug\X;

        class Command {}

        Command::MAIN_CONST;

        PHP,

    'FQ class constant fetch of a global class' => <<<'PHP'
        <?php

        namespace {
            class Command {}
        }

        namespace X {
            \Command::MAIN_CONST;
        }
        ----
        <?php

        namespace Humbug {
            class Command {}
        }

        namespace Humbug\X {
            \Humbug\Command::MAIN_CONST;
        }

        PHP,

    'Class constant fetch of a class of the current namespace with the same short name as an internal class' => <<<'PHP'
        <?php

        namespace X;

        Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug\X;

        Reflector::MAIN_CONST;

        PHP,

    'FQ class constant fetch of an internal global class' => <<<'PHP'
        <?php

        namespace X;

        \Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug\X;

        \Reflector::MAIN_CONST;

        PHP,

    'Class constant fetch of a class of the current namespace with the same short name as an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug\X;

            Foo::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            \Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug\X;

            \Humbug\Foo::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of a global class with the global classes exposed' => SpecWithConfig::create(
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
                \Foo::MAIN_CONST;
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                \Humbug\Foo::MAIN_CONST;
            }

            PHP,
    ),

    'Class constant fetch of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A'],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            Foo::MAIN_CONST;
            ----
            <?php

            namespace A;

            class Foo {}

            \A\Foo::MAIN_CONST;

            PHP,
    ),
];
