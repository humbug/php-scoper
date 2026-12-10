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
        title: 'New expression of a two-part class name in the global scope',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'New expression of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            new Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            new Foo\Bar();
        }

        PHP,

    'FQ new expression of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            new \Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            new \Humbug\Foo\Bar();
        }

        PHP,

    'New expression of an exposed namespaced class' => SpecWithConfig::create(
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
                new Foo\Bar();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                new \Humbug\Foo\Bar();
            }

            PHP,
    ),

    'FQ new expression of an exposed namespaced class' => SpecWithConfig::create(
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
                new \Foo\Bar();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                new \Humbug\Foo\Bar();
            }

            PHP,
    ),

    'New expression of a class of an exposed namespace' => SpecWithConfig::create(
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
                new Foo\Bar();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                new \Humbug\Foo\Bar();
            }

            PHP,
    ),

    'New expression of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                new Foo\Bar();
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                new \Foo\Bar();
            }

            PHP,
    ),

    'New expression of an internal namespaced class' => <<<'PHP'
        <?php

        new Random\Randomizer();
        ----
        <?php

        namespace Humbug;

        new \Random\Randomizer();

        PHP,

    'FQ new expression of an internal namespaced class' => <<<'PHP'
        <?php

        new \Random\Randomizer();
        ----
        <?php

        namespace Humbug;

        new \Random\Randomizer();

        PHP,

    'FQ new expression of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                new \Foo\Bar();
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                new \Foo\Bar();
            }

            PHP,
    ),
];
