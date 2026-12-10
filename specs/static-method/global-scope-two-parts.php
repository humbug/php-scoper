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
        title: 'Static method call of a two-part class name in the global scope',
    ),

    'Static method call of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            Foo\Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            Foo\Bar::main();
        }

        PHP,

    'FQ static method call of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            \Foo\Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            \Humbug\Foo\Bar::main();
        }

        PHP,

    'Static method call of an exposed namespaced class' => SpecWithConfig::create(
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
                Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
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

            namespace {
                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),

    'Static method call of a class of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Foo'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),

    'Static method call of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                Foo\Bar::main();
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                \Foo\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                \Foo\Bar::main();
            }

            PHP,
    ),

    'Static method call of an internal namespaced class' => <<<'PHP'
        <?php

        Random\Randomizer::main();
        ----
        <?php

        namespace Humbug;

        \Random\Randomizer::main();

        PHP,

    'FQ static method call of an internal namespaced class' => <<<'PHP'
        <?php

        \Random\Randomizer::main();
        ----
        <?php

        namespace Humbug;

        \Random\Randomizer::main();

        PHP,
];
