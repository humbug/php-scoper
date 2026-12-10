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
        title: 'Static method call of a single-part class name imported with an aliased use statement in a namespace',
    ),

    'Static method call of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo as X;

            X::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            X::main();
        }

        PHP,

    'FQ static method call of a global class with the same name as an alias' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
            class X {}
        }

        namespace A {
            use Foo as X;

            \X::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
            class X {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            \Humbug\X::main();
        }

        PHP,

    'Static method call of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace A;

        use ArrayIterator as X;

        X::main();
        ----
        <?php

        namespace Humbug\A;

        use ArrayIterator as X;

        X::main();

        PHP,

    'Static method call of an exposed class imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo as X;

                X::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo as X;

                X::main();
            }

            PHP,
    ),

    'FQ static method call of an exposed class imported with an aliased use statement using its original name' => SpecWithConfig::create(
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
                use Foo as X;

                \Foo::main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
                \class_alias('Humbug\Foo', 'Foo', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo as X;

                \Humbug\Foo::main();
            }

            PHP,
    ),

    'Static method call of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo\Bar as X;

            X::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo\Bar as X;

            X::main();
        }

        PHP,

    'Static method call of an exposed namespaced class imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo\Bar as X;

                X::main();
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug\A {
                use Humbug\Foo\Bar as X;

                X::main();
            }

            PHP,
    ),

    'Static method call of a namespaced class imported with an aliased use statement written in a different case' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo\Bar as X;

            x::main();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo\Bar as X;

            x::main();
        }

        PHP,
];
