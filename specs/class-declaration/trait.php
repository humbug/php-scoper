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
        title: 'Trait declaration and use',
    ),

    'Declaration of a trait in the global scope' => <<<'PHP'
        <?php

        trait A {
            public function a() {}
        }

        class B {
            use C;
            use D {
                a as protected b;
                c as d;
                e as private;
            }
            use E, F, G {
                E::a insteadof F, G;
                E::b as protected c;
                E::d as e;
                E::f as private;
            }
        }
        ----
        <?php

        namespace Humbug;

        trait A {
            public function a() {}
        }
        class B {
            use C;
            use D {
                a as protected b;
                c as d;
                e as private;
            }
            use E, F, G {
                E::a insteadof F, G;
                E::b as protected c;
                E::d as e;
                E::f as private;
            }
        }

        PHP,

    'Declaration of a trait in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['B', 'Humbug\B'],
        ],
        spec: <<<'PHP'
            <?php

            trait A {
                public function a() {}
            }

            class B {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
            ----
            <?php

            namespace Humbug;

            trait A {
                public function a() {}
            }
            \class_alias('Humbug\A', 'A', \false);
            class B {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
            \class_alias('Humbug\B', 'B', \false);

            PHP,
    ),

    'Declaration of a trait in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        trait A {
            public function a() {}
        }

        class B {
            use C;
            use D {
                a as protected b;
                c as d;
                e as private;
            }
            use E, F, G {
                E::a insteadof F, G;
                E::b as protected c;
                E::d as e;
                E::f as private;
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        trait A {
            public function a() {}
        }

        class B {
            use C;
            use D {
                a as protected b;
                c as d;
                e as private;
            }
            use E, F, G {
                E::a insteadof F, G;
                E::b as protected c;
                E::d as e;
                E::f as private;
            }
        }

        PHP,

    'Declaration of an exposed namespaced trait' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            trait A {
                public function a() {}
            }

            class B {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
            ----
            <?php

            namespace Humbug\Foo;

            trait A {
                public function a() {}
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            class B {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }

            PHP,
    ),

    'Declaration of traits in different namespaces' => <<<'PHP'
        <?php

        namespace X {
            trait XA
            {
                public function a()
                {
                }
            }
            class XB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }

        namespace Y {
            trait YA
            {
                public function a()
                {
                }
            }
            class YB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }

        namespace Z {
            trait ZA
            {
                public function a()
                {
                }
            }
            class ZB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }
        ----
        <?php

        namespace Humbug\X {
            trait XA
            {
                public function a()
                {
                }
            }
            class XB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }

        namespace Humbug\Y {
            trait YA
            {
                public function a()
                {
                }
            }
            class YB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }

        namespace Humbug\Z {
            trait ZA
            {
                public function a()
                {
                }
            }
            class ZB
            {
                use C;
                use D {
                    a as protected b;
                    c as d;
                    e as private;
                }
                use E, F, G {
                    E::a insteadof F, G;
                    E::b as protected c;
                    E::d as e;
                    E::f as private;
                }
            }
        }

        PHP,

    // https://github.com/humbug/php-scoper/issues/455
    'Use of a FQ namespaced trait in a namespace' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace IvoPetkov;

            class HTML5DOMDocument {
                use \IvoPetkov\Internal\QuerySelector;
            }

            ----
            <?php

            namespace Humbug\IvoPetkov;

            class HTML5DOMDocument {
                use \Humbug\IvoPetkov\Internal\QuerySelector;
            }

            PHP,
    ),

    'Use of a namespaced trait imported with a use statement in a namespace' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace IvoPetkov;

            use IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            ----
            <?php

            namespace Humbug\IvoPetkov;

            use Humbug\IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            PHP,
    ),

    'Use of an exposed namespaced trait imported with a use statement in a namespace' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
        exposeClasses: ['IvoPetkov\Internal\QuerySelector'],
        spec: <<<'PHP'
            <?php

            namespace IvoPetkov;

            use IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            ----
            <?php

            namespace Humbug\IvoPetkov;

            use Humbug\IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            PHP,
    ),

    'Use of an excluded namespaced trait imported with a use statement in a namespace' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
        excludeClasses: ['IvoPetkov\Internal\QuerySelector'],
        spec: <<<'PHP'
            <?php

            namespace IvoPetkov;

            use IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            ----
            <?php

            namespace Humbug\IvoPetkov;

            use IvoPetkov\Internal\QuerySelector;

            class HTML5DOMDocument {
                use QuerySelector;
            }

            PHP,
    ),

    'Declaration of constants in a trait, an enum and a namespace referencing class constants of a class imported with a use statement and of FQ namespaced classes' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Status;

        trait T
        {
            public const DEFAULT = Status::Active;
            final public const OTHER = \X\Other::Draft;
        }

        enum E: string implements \X\I
        {
            const DEFAULT = Status::Active;

            case A = 'a';
        }

        const STATUS = Status::Active;

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Status;

        trait T
        {
            public const DEFAULT = Status::Active;
            final public const OTHER = \Humbug\X\Other::Draft;
        }

        enum E: string implements \Humbug\X\I
        {
            const DEFAULT = Status::Active;

            case A = 'a';
        }

        const STATUS = Status::Active;

        PHP,

    'Use of an exposed global trait in the global scope' => SpecWithConfig::create(
        exposeClasses: ['T'],
        spec: <<<'PHP'
            <?php

            class A {
                use T;
                use U;
            }
            ----
            <?php

            namespace Humbug;

            class A {
                use \Humbug\T;
                use U;
            }

            PHP,
    ),
];
