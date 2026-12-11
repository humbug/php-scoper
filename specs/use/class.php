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
        title: 'Use statements of classes',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'Use statement of a global class' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;

        PHP,

    'FQ use statement of a global class' => <<<'PHP'
        <?php

        class Foo {}

        use \Foo;

        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;

        PHP,

    'Use statement of an internal class' => <<<'PHP'
        <?php

        use ArrayIterator;

        ----
        <?php

        namespace Humbug;

        use ArrayIterator;

        PHP,

    'FQ use statement of an internal class' => <<<'PHP'
        <?php

        use \ArrayIterator;

        ----
        <?php

        namespace Humbug;

        use \ArrayIterator;

        PHP,

    'Use statement of an undeclared global class' => <<<'PHP'
        <?php

        use Unknown;

        ----
        <?php

        namespace Humbug;

        use Humbug\Unknown;

        PHP,

    'Use statement of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            use Foo;

            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            use Humbug\Foo;

            PHP,
    ),

    'Use statement of a global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [''],
        spec: <<<'PHP'
            <?php

            class Foo {}

            use Foo;

            ----
            <?php

            namespace {
                class Foo {}
                use Foo;
            }

            PHP,
    ),

    'Use statement of an exposed global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [''],
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            class Foo {}

            use Foo;

            ----
            <?php

            namespace {
                class Foo {}
                use Foo;
            }

            PHP,
    ),

    'Use statement of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar;
        }

        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar;
        }

        PHP,

    'Use statement of an already prefixed namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Humbug\Foo\Bar;
        }

        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar;
        }

        PHP,

    'Use statement of an exposed namespaced class' => SpecWithConfig::create(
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
                use Foo\Bar;
            }

            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar;
            }

            PHP,
    ),

    'Use statement of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo\Bar;
            }

            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                use Foo\Bar;
            }

            PHP,
    ),

    'Use statement of a class of an excluded namespace with a global class of the same name as the namespace exposed' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo\Bar;
            }

            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                use Foo\Bar;
            }

            PHP,
    ),

    'Use statement of an excluded namespace used as a prefix in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Acme;

            new Acme\Foo();
            ----
            <?php

            namespace Humbug\X;

            use Acme;

            new Acme\Foo();

            PHP,
    ),

    'Use statement of an internal class with a different case' => <<<'PHP'
        <?php

        use arrayiterator;
        ----
        <?php

        namespace Humbug;

        use arrayiterator;

        PHP,

    'Use statement of an excluded class' => SpecWithConfig::create(
        excludeClasses: ['Foo\Bar', 'Baz'],
        spec: <<<'PHP'
            <?php

            use Foo\Bar;
            use Baz;
            ----
            <?php

            namespace Humbug;

            use Foo\Bar;
            use Baz;

            PHP,
    ),

    'Use statement of an exposed class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        exposeClasses: ['Foo\Bar'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo\Bar;
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                use Foo\Bar;
            }

            PHP,
    ),
];
