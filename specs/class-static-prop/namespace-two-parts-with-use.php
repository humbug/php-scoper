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
        title: 'Static property fetch of a two-part class name partially imported with a use statement in a namespace',
    ),

    'Static property fetch of a namespaced class partially imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace X {
            use Foo;

            Foo\Bar::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            use Humbug\Foo;

            Foo\Bar::$mainStaticProp;
        }

        PHP,

    'Static property fetch of a namespaced class partially imported with a two-part use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace Foo\Bar {
            class X {}
        }

        namespace X {
            use Foo\Bar;

            Bar\X::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\Foo\Bar {
            class X {}
        }

        namespace Humbug\X {
            use Humbug\Foo\Bar;

            Bar\X::$mainStaticProp;
        }

        PHP,

    'FQ static property fetch of a namespaced class partially imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            class Bar {}
        }

        namespace X {
            use Foo;

            \Foo\Bar::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            use Humbug\Foo;

            \Humbug\Foo\Bar::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an exposed namespaced class partially imported with a use statement' => SpecWithConfig::create(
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

            namespace X {
                use Foo;

                Foo\Bar::$mainStaticProp;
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

            namespace Humbug\X {
                use Humbug\Foo;

                Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),

    'FQ static property fetch of an exposed namespaced class partially imported with a use statement' => SpecWithConfig::create(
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

            namespace X {
                use Foo;

                \Foo\Bar::$mainStaticProp;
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

            namespace Humbug\X {
                use Humbug\Foo;

                \Humbug\Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),
];
