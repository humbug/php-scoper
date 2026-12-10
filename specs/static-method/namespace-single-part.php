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
        title: 'Static method call of a single-part class name in a namespace',
    ),

    'Static method call of a class of the current namespace' => <<<'PHP'
        <?php

        namespace A;

        class Foo {}

        Foo::main();
        ----
        <?php

        namespace Humbug\A;

        class Foo {}

        Foo::main();

        PHP,

    'FQ static method call of a global class' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            \Foo::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            \Humbug\Foo::main();
        }

        PHP,

    'FQ static method call of an internal class' => <<<'PHP'
        <?php

        namespace A;

        \Closure::bind();
        ----
        <?php

        namespace Humbug\A;

        \Closure::bind();

        PHP,

    'Static method call of a class of the current namespace with the same name as an internal class' => <<<'PHP'
        <?php

        namespace A;

        ArrayIterator::main();
        ----
        <?php

        namespace Humbug\A;

        ArrayIterator::main();

        PHP,

    'Static method call of an exposed class of the current namespace' => SpecWithConfig::create(
        exposeClasses: ['A\Foo'],
        expectedRecordedClasses: [
            ['A\Foo', 'Humbug\A\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            Foo::main();
            ----
            <?php

            namespace Humbug\A;

            class Foo {}
            \class_alias('Humbug\A\Foo', 'A\Foo', \false);

            Foo::main();

            PHP,
    ),

    'FQ static method call of an exposed global class' => SpecWithConfig::create(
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
                \Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                \Humbug\Foo::main();
            }

            PHP,
    ),

    'FQ static method call of a global class with the global classes exposed' => SpecWithConfig::create(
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
                \Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                \Humbug\Foo::main();
            }

            PHP,
    ),

    'Static method call of a class of an excluded current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A'],
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            Foo::main();
            ----
            <?php

            namespace A;

            class Foo {}

            \A\Foo::main();

            PHP,
    ),
];
