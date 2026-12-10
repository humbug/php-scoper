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
        title: 'Static method call of a two-part class name partially imported with an aliased use statement in the global scope',
    ),

    'Static method call of a namespaced class partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo as A;

            A\Bar::main();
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
            use Humbug\Foo as A;

            A\Bar::main();
        }

        PHP,

    'FQ static method call of a namespaced class whose first part is the same as an alias' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            class Bar {}
        }

        namespace {
            use Foo as A;

            \A\Bar::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo as A;

            \Humbug\A\Bar::main();
        }

        PHP,

    'Static method call of an exposed namespaced class partially imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo as A;

                A\Bar::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo as A;

                A\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of a non-exposed namespaced class whose first part is the same as an alias' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace A {
                class Bar {}
            }

            namespace {
                use Foo as A;

                \A\Bar::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\A {
                class Bar {}
            }

            namespace Humbug {
                use Humbug\Foo as A;

                \Humbug\A\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of a namespaced class whose first part is imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo as A;

            \Foo\Bar::main();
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
            use Humbug\Foo as A;

            \Humbug\Foo\Bar::main();
        }

        PHP,

    'FQ static method call of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as A;

            \Foo\Bar::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as A;

            \Humbug\Foo\Bar::main();
        }

        PHP,

    'FQ static method call of an exposed namespaced class whose first part is imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace Foo {
                class Bar {}
            }

            namespace {
                use Foo as A;

                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo as A;

                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),

    'FQ static method call of an exposed namespaced class imported with an aliased use statement' => SpecWithConfig::create(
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

                \Foo\Bar::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                use Humbug\Foo\Bar as A;

                \Humbug\Foo\Bar::main();
            }

            PHP,
    ),
];
