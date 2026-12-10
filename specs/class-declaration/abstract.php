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
        title: 'Abstract class declaration',
    ),

    'Declaration of an abstract class in the global scope' => <<<'PHP'
        <?php

        abstract class A {
            public function a() {}
            abstract public function b();
        }
        ----
        <?php

        namespace Humbug;

        abstract class A {
            public function a() {}
            abstract public function b();
        }

        PHP,

    'Declaration of an abstract class in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Humbug;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    // TODO: with the global namespace excluded, global classes are not prefixed, so no `class_alias()` should be appended and nothing should be recorded.
    'Declaration of an abstract class in the global scope with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace {
                abstract class A {
                    public function a() {}
                    abstract public function b();
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an exposed abstract global class' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Humbug;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    // TODO: with the global namespace excluded, global classes are not prefixed, so no `class_alias()` should be appended and nothing should be recorded.
    'Declaration of an exposed abstract global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace {
                abstract class A {
                    public function a() {}
                    abstract public function b();
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an abstract class in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        abstract class A {
            public function a() {}
            abstract public function b();
        }
        ----
        <?php

        namespace Humbug\Foo;

        abstract class A {
            public function a() {}
            abstract public function b();
        }

        PHP,

    'Declaration of an abstract class in a namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Humbug\Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }

            PHP,
    ),

    'Declaration of an abstract class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }

            PHP,
    ),

    'Declaration of an abstract class of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Foo'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Humbug\Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    'Declaration of an exposed abstract namespaced class' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Humbug\Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    'Declaration of abstract classes of an excluded namespace and of its sub-namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
            }

            abstract class AA {}

            abstract class B {}

            namespace Foo\A;

            abstract class B {}

            ----
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
            }

            abstract class AA {}

            abstract class B {}

            namespace Foo\A;

            abstract class B {}

            PHP,
    ),

    'Declaration of exposed and non-exposed abstract classes in different namespaces including the global namespace' => SpecWithConfig::create(
        exposeClasses: ['Foo\WA', 'Bar\WB', 'WC'],
        expectedRecordedClasses: [
            ['Foo\WA', 'Humbug\Foo\WA'],
            ['Bar\WB', 'Humbug\Bar\WB'],
            ['WC', 'Humbug\WC'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo {

                abstract class A {
                    public function a() {}
                }

                abstract class WA {
                    public function a() {}
                }
            }

            namespace Bar {

                abstract class B {
                    public function b() {}
                }

                abstract class WB {
                    public function b() {}
                }
            }

            namespace {

                abstract class C {
                    public function c() {}
                }

                abstract class WC {
                    public function c() {}
                }
            }
            ----
            <?php

            namespace Humbug\Foo {

                abstract class A {
                    public function a() {}
                }

                abstract class WA {
                    public function a() {}
                }
                \class_alias('Humbug\Foo\WA', 'Foo\WA', \false);
            }

            namespace Humbug\Bar {

                abstract class B {
                    public function b() {}
                }

                abstract class WB {
                    public function b() {}
                }
                \class_alias('Humbug\Bar\WB', 'Bar\WB', \false);
            }

            namespace Humbug {

                abstract class C {
                    public function c() {}
                }

                abstract class WC {
                    public function c() {}
                }
                \class_alias('Humbug\WC', 'WC', \false);
            }

            PHP,
    ),

    'Declaration of an exposed abstract namespaced class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        exposeClasses: ['Foo\A'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }
            ----
            <?php

            namespace Foo;

            abstract class A {
                public function a() {}
                abstract public function b();
            }

            PHP,
    ),
];
