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
        title: 'New expression of a single-part class name imported with an aliased use statement in the global scope',
    ),

    'New expression of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            new X();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            new X();
        }

        PHP,

    'New expression of a global class imported with an aliased use statement using its original name' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace {
            use Foo as X;

            new Foo();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            new Foo();
        }

        PHP,

    'FQ new expression of a global class with the same name as the alias of a global class' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
            class X {}
        }

        namespace {
            use Foo as X;

            new \X();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
            class X {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            new \Humbug\X();
        }

        PHP,

    'FQ new expression of a global class imported with an aliased use statement using its original name' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
            class X {}
        }

        namespace {
            use Foo as X;

            new \Foo();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
            class X {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            new \Humbug\Foo();
        }

        PHP,

    'New expression of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        use ArrayIterator as X;

        new X([]);
        ----
        <?php

        namespace Humbug;

        use ArrayIterator as X;
        new X([]);

        PHP,

    'New expression of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as A;

            new A();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as A;

            new A();
        }

        PHP,

    'New expression of an exposed namespaced class imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo\Bar as A;

                new A();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar as A;

                new A();
            }

            PHP,
    ),

    'New expression of an exposed class imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo as X;

                new X();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug {
                use Humbug\Foo as X;

                new X();
            }

            PHP,
    ),

    'FQ new expression of a global class with the same name as the alias of a namespaced class' => <<<'PHP'
        <?php

        namespace {
            class A {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as A;

            new \A();
        }
        ----
        <?php

        namespace Humbug {
            class A {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as A;

            new \Humbug\A();
        }

        PHP,
];
