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
        title: 'Static method call of a two-part class name in a namespace',
    ),

    'Static method call of a namespaced class relative to the current namespace' => <<<'PHP'
        <?php

        namespace X\Foo {
            class Bar {}
        }

        namespace X {
            Foo\Bar::main();
        }
        ----
        <?php

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            Foo\Bar::main();
        }

        PHP,

    'FQ static method call of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace X {
            \Foo\Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            \Humbug\Foo\Bar::main();
        }

        PHP,

    'Static method call of an exposed namespaced class relative to the current namespace' => SpecWithConfig::create(
        exposeClasses: ['X\Foo\Bar'],
        expectedRecordedClasses: [
            ['X\Foo\Bar', 'Humbug\X\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X\Foo {
                class Bar {}
            }

            namespace X {
                Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\X\Foo {
                class Bar {}
                \class_alias('Humbug\X\Foo\Bar', 'X\Foo\Bar', \false);
            }

            namespace Humbug\X {
                Foo\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of a namespaced class with the same name relative to the current namespace exposed' => SpecWithConfig::create(
        exposeClasses: ['X\Foo\Bar'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace X {
                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
            }

            namespace Humbug\X {
                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of an exposed namespaced class' => SpecWithConfig::create(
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
                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug\A {
                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),

    'Static method call of a class of an excluded namespace relative to the current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A\Foo'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                Foo\Bar::main();
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace Humbug\A {
                \A\Foo\Bar::main();
            }

            PHP,
    ),

    'Static method call of a namespaced class with all namespaces excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^.*$/'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                Foo\Bar::main();
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                \A\Foo\Bar::main();
            }

            PHP,
    ),
];
