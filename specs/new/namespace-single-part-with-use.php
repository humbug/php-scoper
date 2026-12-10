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
        title: 'New expression of a single-part class name imported with a use statement in a namespace',
    ),

    'New expression of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo;

            new Foo();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo;

            new Foo();
        }

        PHP,

    'FQ new expression of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo;

            new \Foo();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo;

            new \Humbug\Foo();
        }

        PHP,

    'New expression of an exposed class imported with a use statement' => SpecWithConfig::create(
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
                use Foo;

                new Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo;

                new Foo();
            }

            PHP,
    ),

    'FQ new expression of an exposed class imported with a use statement' => SpecWithConfig::create(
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
                use Foo;

                new \Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo;

                new \Humbug\Foo();
            }

            PHP,
    ),

    'New expression of a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo\Bar;

            new Bar();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo\Bar;

            new Bar();
        }

        PHP,

    'New expression of an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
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

                new Bar();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo\Bar;

                new Bar();
            }

            PHP,
    ),

    'New expression of an internal class imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use ArrayIterator;

        new ArrayIterator();
        ----
        <?php

        namespace Humbug\A;

        use ArrayIterator;

        new ArrayIterator();

        PHP,

    'FQ new expression of an internal class imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use ArrayIterator;

        new \ArrayIterator();
        ----
        <?php

        namespace Humbug\A;

        use ArrayIterator;

        new \ArrayIterator();

        PHP,

    'New expression of a class of an excluded namespace imported with a use statement' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace A {
                use Foo\Bar;

                new Bar();
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug\A {
                use Foo\Bar;

                new Bar();
            }

            PHP,
    ),
];
