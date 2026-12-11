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
        title: 'Class declaration',
    ),

    'Declaration of a class in the global scope' => <<<'PHP'
        <?php

        class A {
            public function a() {}
        }
        ----
        <?php

        namespace Humbug;

        class A {
            public function a() {}
        }

        PHP,

    'Declaration of a class in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            class A {
                public function a() {}
            }
            ----
            <?php

            namespace Humbug;

            class A {
                public function a() {}
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    'Declaration of a class in an if statement in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if ($condition) {
                class A {
                    public function a() {}
                }
            }
            ----
            <?php

            namespace Humbug;

            if ($condition) {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an internal class in the global scope' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['Normalizer', 'Humbug\Normalizer'],
        ],
        spec: <<<'PHP'
            <?php

            class Normalizer {}
            ----
            <?php

            namespace Humbug;

            class Normalizer {}
            \class_alias('Humbug\Normalizer', 'Normalizer', \false);

            PHP,
    ),

    'Declaration of an internal class in the global scope with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        spec: <<<'PHP'
            <?php

            class Normalizer {}
            ----
            <?php

            namespace {
                class Normalizer {}
            }

            PHP,
    ),

    'Declaration of a class in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        class A {
            public function a() {}
        }
        ----
        <?php

        namespace Humbug\Foo;

        class A {
            public function a() {}
        }

        PHP,

    'Declaration of a class in a namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public function a() {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public function a() {}
            }

            PHP,
    ),

    'Declaration of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public function a() {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public function a() {}
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    // This is a pure anti-regression test – no need to excessively test this
    // in the other spec files
    'Declaration of a namespaced class exposed with a regex' => SpecWithConfig::create(
        exposeClasses: ['/^Foo\\\A$/'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public function a() {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public function a() {}
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    'Declaration of classes in different namespaces' => <<<'PHP'
        <?php

        namespace Foo {

            class A {
                public function a() {}
            }
        }

        namespace Bar {

            class B {
                public function b() {}
            }
        }

        namespace {

            class C {
                public function c() {}
            }
        }
        ----
        <?php

        namespace Humbug\Foo {

            class A {
                public function a() {}
            }
        }

        namespace Humbug\Bar {

            class B {
                public function b() {}
            }
        }

        namespace Humbug {

            class C {
                public function c() {}
            }
        }

        PHP,

    'Declaration of exposed classes in different namespaces' => SpecWithConfig::create(
        exposeClasses: [
            'Foo\A',
            'Bar\B',
        ],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
            ['Bar\B', 'Humbug\Bar\B'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {

                class A {
                    public function a() {}
                }

                class B {
                    public function b() {}
                }

                class C {
                    public function c() {}
                }
            }

            namespace Bar {

                class A {
                    public function a() {}
                }

                class B {
                    public function b() {}
                }

                class C {
                    public function c() {}
                }
            }

            namespace {

                class A {
                    public function a() {}
                }

                class B {
                    public function b() {}
                }

                class C {
                    public function c() {}
                }
            }
            ----
            <?php

            namespace Humbug\Foo {

                class A {
                    public function a() {}
                }
                \class_alias('Humbug\Foo\A', 'Foo\A', \false);

                class B {
                    public function b() {}
                }

                class C {
                    public function c() {}
                }
            }

            namespace Humbug\Bar {

                class A {
                    public function a() {}
                }

                class B {
                    public function b() {}
                }
                \class_alias('Humbug\Bar\B', 'Bar\B', \false);

                class C {
                    public function c() {}
                }
            }

            namespace Humbug {

                class A {
                    public function a() {}
                }

                class B {
                    public function b() {}
                }

                class C {
                    public function c() {}
                }
            }

            PHP,
    ),

    'Declaration of an excluded global class' => SpecWithConfig::create(
        excludeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            class A {
                public function a() {}
            }
            ----
            <?php

            namespace Humbug;

            class A {
                public function a() {}
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    'Declaration of a namespaced class named like an internal class' => <<<'PHP'
        <?php

        namespace Foo;

        class DateTime {}
        class Normalizer {}
        ----
        <?php

        namespace Humbug\Foo;

        class DateTime {}
        class Normalizer {}

        PHP,

    'Declaration of an exposed class in a closure' => SpecWithConfig::create(
        exposeClasses: ['B'],
        expectedRecordedClasses: [
            ['B', 'Humbug\B'],
        ],
        spec: <<<'PHP'
            <?php

            $x = function () {
                class B {}
            };
            ----
            <?php

            namespace Humbug;

            $x = function () {
                class B {}
                \class_alias('Humbug\B', 'B', \false);
            };

            PHP,
    ),

    'Declaration of an exposed class in a method body' => SpecWithConfig::create(
        exposeClasses: ['B'],
        expectedRecordedClasses: [
            ['B', 'Humbug\B'],
        ],
        spec: <<<'PHP'
            <?php

            class A {
                public function create() {
                    class B {}
                }
            }
            ----
            <?php

            namespace Humbug;

            class A {
                public function create() {
                    class B {}
                    \class_alias('Humbug\B', 'B', \false);
                }
            }

            PHP,
    ),

    'Declaration of a typed class constant in a namespace (PHP 8.3)' => SpecWithConfig::create(
        phpVersionUsed: 80_300,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Foo {
                const Local C = null;
            }
            ----
            <?php

            namespace Humbug\Acme;

            class Foo {
                const Local C = null;
            }

            PHP,
    ),

    'Declaration of class constants typed with a fully qualified and an imported class in a namespace (PHP 8.3)' => SpecWithConfig::create(
        phpVersionUsed: 80_300,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Foo\Bar;

            class Foo {
                const \Acme\Local A = null;
                const Bar B = null;
            }
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\Foo\Bar;

            class Foo {
                const \Humbug\Acme\Local A = null;
                const Bar B = null;
            }

            PHP,
    ),
];
