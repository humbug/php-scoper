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
        title: 'Class static property call of a class imported with an aliased use statement in a namespace',
    ),

    'Constant call on a aliased class which is imported via an aliased use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo as X;

            X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            X::$mainStaticProp;
        }

        PHP,

    'FQ constant call on a aliased class which is imported via an aliased use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
            class X {}
        }

        namespace A {
            use Foo as X;

            \X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
            class X {}
        }

        namespace Humbug\A {
            use Humbug\Foo as X;

            \Humbug\X::$mainStaticProp;
        }

        PHP,

    'Constant call on an exposed class which is imported via an aliased use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace A;

        use Reflector as X;

        X::$mainStaticProp;
        ----
        <?php

        namespace Humbug\A;

        use Reflector as X;

        X::$mainStaticProp;

        PHP,

    'FQ constant call on an internal class which is imported via an aliased use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace {
            class X {}
        }

        namespace A {
            use Reflector as X;

            \X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class X {}
        }

        namespace Humbug\A {
            use Reflector as X;

            \Humbug\X::$mainStaticProp;
        }

        PHP,

    'FQ constant call on an exposed class which is imported via an aliased use statement and which belongs to the global namespace' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace {
                class X {}
            }

            namespace A {
                use Foo as X;

                \Foo::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug {
                class X {}
            }

            namespace Humbug\A {
                use Humbug\Foo as X;

                \Humbug\Foo::$mainStaticProp;
            }

            PHP,
    ),

    'Constant call on a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace A {
            use Foo\Bar as X;

            X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\A {
            use Humbug\Foo\Bar as X;

            X::$mainStaticProp;
        }

        PHP,
];
