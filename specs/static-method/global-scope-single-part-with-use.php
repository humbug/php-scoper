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
        title: 'Static method call statement of a class imported via a use statement in the global scope',
    ),

    'Static method call statement of a class belonging to the global namespace imported via a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        Foo::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        Foo::main();

        PHP,

    'FQ static method call statement of a class belonging to the global namespace imported via a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        \Foo::main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        \Humbug\Foo::main();

        PHP,

    'Static method call statement of a class belonging to the global namespace which has been exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            use Closure;

            Closure::bind();
            ----
            <?php

            namespace Humbug;

            use Closure;
            Closure::bind();

            PHP,
    ),

    'FQ static method call statement of a class belonging to the global namespace which has been exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            use Closure;

            \Closure::bind();
            ----
            <?php

            namespace Humbug;

            use Closure;
            \Closure::bind();

            PHP,
    ),

    'Static method call statement of a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar;

            Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar;

            Bar::main();
        }

        PHP,

    'Static method call statement of an exposed namespaced class partially imported with a use statement static method call statement of an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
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

                Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar;

                Bar::main();
            }

            PHP,
    ),

    'FQ static method call statement of a namespaced class imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            class Bar {}

            use Foo\Bar;

            \Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            class Bar {}

            use Humbug\Foo\Bar;

            \Humbug\Bar::main();
        }

        PHP,

    'FQ static method call statement of an exposed namespaced class imported with a use statement' => SpecWithConfig::create(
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
                class Bar {}

                use Foo\Bar;

                \Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                class Bar {}

                use Humbug\Foo\Bar;

                \Humbug\Bar::main();
            }

            PHP,
    ),
];
