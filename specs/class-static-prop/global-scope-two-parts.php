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
        title: 'Static property fetch of a two-part class name in the global scope',
    ),

    'Static property fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace PHPUnit {
            class Command {}
        }

        namespace {
            PHPUnit\Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\PHPUnit {
            class Command {}
        }

        namespace Humbug {
            PHPUnit\Command::$mainStaticProp;
        }

        PHP,

    'FQ static property fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace PHPUnit {
            class Command {}
        }

        namespace {
            \PHPUnit\Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug\PHPUnit {
            class Command {}
        }

        namespace Humbug {
            \Humbug\PHPUnit\Command::$mainStaticProp;
        }

        PHP,

    'Static property fetch of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['PHPUnit\Command'],
        expectedRecordedClasses: [
            ['PHPUnit\Command', 'Humbug\PHPUnit\Command'],
        ],
        spec: <<<'PHP'
            <?php

            namespace PHPUnit {
                class Command {}
            }

            namespace {
                PHPUnit\Command::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\PHPUnit {
                class Command {}
                \class_alias('Humbug\PHPUnit\Command', 'PHPUnit\Command', \false);
            }

            namespace Humbug {
                \Humbug\PHPUnit\Command::$mainStaticProp;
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

            namespace {
                \PHPUnit\Command::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\PHPUnit {
                class Command {}
                \class_alias('Humbug\PHPUnit\Command', 'PHPUnit\Command', \false);
            }

            namespace Humbug {
                \Humbug\PHPUnit\Command::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a class of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Foo'],
        expectedRecordedClasses: [
            ['Foo\Bar', 'Humbug\Foo\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                Foo\Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace Humbug\Foo {
                class Bar {}
                \class_alias('Humbug\Foo\Bar', 'Foo\Bar', \false);
            }

            namespace Humbug {
                \Humbug\Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                Foo\Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                \Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),

    'FQ static property fetch of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace {
                \Foo\Bar::$mainStaticProp;
            }
            ----
            <?php

            namespace Foo {
                class Bar {}
            }

            namespace Humbug {
                \Foo\Bar::$mainStaticProp;
            }

            PHP,
    ),

    'Static property fetch of an internal namespaced class' => <<<'PHP'
        <?php

        Random\Randomizer::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        \Random\Randomizer::$mainStaticProp;

        PHP,

    'FQ static property fetch of an internal namespaced class' => <<<'PHP'
        <?php

        \Random\Randomizer::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        \Random\Randomizer::$mainStaticProp;

        PHP,
];
