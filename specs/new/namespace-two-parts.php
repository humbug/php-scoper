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
        title: 'New expression of a two-part class name in a namespace',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'New expression of a namespaced class relative to the current namespace' => <<<'PHP'
        <?php

        namespace X\Foo {
            class Bar {}
        }

        namespace X {
            new Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            new Foo\Bar();
        }

        PHP,

    'FQ new expression of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace X\Foo {
            class Bar {}
        }

        namespace X {
            new \Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            new \Humbug\Foo\Bar();
        }

        PHP,

    'New expression of an exposed namespaced class relative to the current namespace' => SpecWithConfig::create(
        exposeClasses: ['A\Foo\Bar'],
        expectedRecordedClasses: [
            ['A\Foo\Bar', 'Humbug\A\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                new Foo\Bar();
            }
            ----
            <?php

            namespace Humbug\A\Foo {
                class Bar {}
                \class_alias('Humbug\A\Foo\Bar', 'A\Foo\Bar', \false);
            }

            namespace Humbug\A {
                new Foo\Bar();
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

            namespace A {
                new \Foo\Bar();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug\A {
                new \Humbug\Foo\Bar();
            }

            PHP,
    ),

    'New expression of a class of an excluded namespace relative to the current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A\Foo'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                new Foo\Bar();
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace Humbug\A {
                new \A\Foo\Bar();
            }

            PHP,
    ),

    'New expression of a namespaced class with all namespaces excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^.*$/'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                new Foo\Bar();
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                new \A\Foo\Bar();
            }

            PHP,
    ),
];
