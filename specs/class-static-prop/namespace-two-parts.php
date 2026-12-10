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
        title: 'Static property fetch of a two-part class name in a namespace',
    ),

    'Static property fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace X\PHPUnit {
            class Command {}
        }

        namespace X {
            PHPUnit\Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\X\PHPUnit {
            class Command {}
        }

        namespace Humbug\X {
            PHPUnit\Command::$mainStaticProp;
        }

        PHP,

    'FQ static property fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace PHPUnit {
            class Command {}
        }

        namespace X {
            \PHPUnit\Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\PHPUnit {
            class Command {}
        }

        namespace Humbug\X {
            \Humbug\PHPUnit\Command::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['X\PHPUnit\Command'],
        expectedRecordedClasses: [
            ['X\PHPUnit\Command', 'Humbug\X\PHPUnit\Command'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace X {
                PHPUnit\Command::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\X\PHPUnit {
                class Command {}
                \class_alias('Humbug\X\PHPUnit\Command', 'X\PHPUnit\Command', \false);
            }

            namespace Humbug\X {
                PHPUnit\Command::$mainStaticProp;
            }

            PHP,
    ),

    'FQ static property fetch of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['PHPUnit\Command'],
        expectedRecordedClasses: [
            ['PHPUnit\Command', 'Humbug\PHPUnit\Command'],
        ],
        spec: <<<'PHP'
            <?php

            namespace PHPUnit {
                class Command {}
            }

            namespace X {
                \PHPUnit\Command::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\PHPUnit {
                class Command {}
                \class_alias('Humbug\PHPUnit\Command', 'PHPUnit\Command', \false);
            }

            namespace Humbug\X {
                \Humbug\PHPUnit\Command::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a class of an excluded namespace relative to the current namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A\Foo'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                Foo\Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace Humbug\A {
                \A\Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a namespaced class with all namespaces excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^.*$/'],
        spec: <<<'PHP'
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                Foo\Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace A\Foo {
                class Bar {}
            }

            namespace A {
                \A\Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),
];
