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
        title: 'Static method call of a two-part class name partially imported with an aliased use statement in a namespace',
    ),

    'Static method call of a namespaced class partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo as X;

            X\Bar::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            X\Bar::main();
        }

        PHP,

    'FQ static method call of a namespaced class whose first part is the same as an alias' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace X {
            class Bar {}
        }

        namespace A {
            use Foo as X;

            \X\Bar::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\X {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            \Humbug\X\Bar::main();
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

            namespace A {
                use Foo as X;

                X\Bar::main();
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

            namespace Humbug\A {
                use Humbug\Foo as X;

                X\Bar::main();
            }

            PHP,
    ),

    'Static method call of a namespaced class partially imported with an aliased use statement written in a different case' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo as X;

            x\Bar::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            x\Bar::main();
        }

        PHP,

    'Static method call of a namespaced class partially imported with an aliased two-part use statement' => <<<'PHP'
        <?php

        namespace X {
            class Foo {}
        }

        namespace X\Foo {
            class Bar {}
        }

        namespace A {
            use X\Foo as Y;

            Y\Bar::main();
        }
        ----
        <?php

        namespace Humbug\X {
            class Foo {}
        }

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\X\Foo as Y;

            Y\Bar::main();
        }

        PHP,
];
