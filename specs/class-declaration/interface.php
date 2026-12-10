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
        title: 'Interface declaration',
    ),

    'Declaration of an interface in the global scope' => <<<'PHP'
        <?php

        class C {}
        class D {}

        interface A extends C, D, Iterator {
            public function a();
        }
        ----
        <?php

        namespace Humbug;

        class C {}
        class D {}
        interface A extends C, D, \Iterator {
            public function a();
        }

        PHP,

    'Declaration of an excluded global interface' => SpecWithConfig::create(
        excludeClasses: ['NewPhp20Interface'],
        expectedRecordedClasses: [
            ['NewPhp20Interface', 'Humbug\NewPhp20Interface'],
        ],
        spec: <<<'PHP'
            <?php

            interface NewPhp20Interface {}
            ----
            <?php

            namespace Humbug;

            interface NewPhp20Interface {}
            \class_alias('Humbug\NewPhp20Interface', 'NewPhp20Interface', \false);

            PHP,
    ),

    'Declaration of an excluded global interface in an if statement' => SpecWithConfig::create(
        excludeClasses: ['NewPhp20Interface'],
        expectedRecordedClasses: [
            ['NewPhp20Interface', 'Humbug\NewPhp20Interface'],
        ],
        spec: <<<'PHP'
            <?php

            if (PHP_VERSION_ID <= 200000) {
                interface NewPhp20Interface {}
            }
            ----
            <?php

            namespace Humbug;

            if (\PHP_VERSION_ID <= 200000) {
                interface NewPhp20Interface {}
                \class_alias('Humbug\NewPhp20Interface', 'NewPhp20Interface', \false);
            }

            PHP,
    ),

    'Declaration of an interface in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['C', 'Humbug\C'],
            ['D', 'Humbug\D'],
        ],
        spec: <<<'PHP'
            <?php

            class C {}
            class D {}

            interface A extends C, D, Iterator {
                public function a();
            }
            ----
            <?php

            namespace Humbug;

            class C {}
            \class_alias('Humbug\C', 'C', \false);
            class D {}
            \class_alias('Humbug\D', 'D', \false);
            interface A extends C, D, \Iterator {
                public function a();
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    'Declaration of an interface in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        use Iterator;

        class C {}
        class D {}

        interface A extends C, D, Iterator
        {
            public function a();
        }
        ----
        <?php

        namespace Humbug\Foo;

        use Iterator;

        class C {}
        class D {}

        interface A extends C, D, Iterator
        {
            public function a();
        }

        PHP,

    'Declaration of an interface in a namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace Foo;

            use Iterator;

            class C {}
            class D {}

            interface A extends C, D, Iterator
            {
                public function a();
            }
            ----
            <?php

            namespace Humbug\Foo;

            use Iterator;

            class C {}
            class D {}

            interface A extends C, D, Iterator
            {
                public function a();
            }

            PHP,
    ),

    'Declaration of an exposed namespaced interface' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            use Iterator;

            class C {}
            class D {}

            interface A extends C, D, Iterator
            {
                public function a();
            }
            ----
            <?php

            namespace Humbug\Foo;

            use Iterator;

            class C {}
            class D {}

            interface A extends C, D, Iterator
            {
                public function a();
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    'Declaration of interfaces in different namespaces' => <<<'PHP'
        <?php

        namespace X {
            class D {}
            class E {}

            interface A extends D, E
            {
                public function a();
            }
        }

        namespace Y {
            class D {}
            class E {}

            interface B extends D, E
            {
                public function a();
            }
        }

        namespace Z {
            class D {}
            class E {}

            interface C extends D, E
            {
                public function a();
            }
        }
        ----
        <?php

        namespace Humbug\X {
            class D {}
            class E {}

            interface A extends D, E
            {
                public function a();
            }
        }

        namespace Humbug\Y {
            class D {}
            class E {}

            interface B extends D, E
            {
                public function a();
            }
        }

        namespace Humbug\Z {
            class D {}
            class E {}

            interface C extends D, E
            {
                public function a();
            }
        }

        PHP,

    'Declaration of an internal interface' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['Stringable', 'Humbug\Stringable'],
        ],
        spec: <<<'PHP'
            <?php

            interface Stringable
            {
                public function __toString(): string;
            }
            ----
            <?php

            namespace Humbug;

            interface Stringable
            {
                public function __toString(): string;
            }
            \class_alias('Humbug\Stringable', 'Stringable', \false);

            PHP,
    ),

    'Declaration of an internal interface in an if statement' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['Stringable', 'Humbug\Stringable'],
        ],
        spec: <<<'PHP'
            <?php

            if (\PHP_VERSION_ID < 80000) {
                interface Stringable
                {
                    public function __toString(): string;
                }
            }
            ----
            <?php

            namespace Humbug;

            if (\PHP_VERSION_ID < 80000) {
                interface Stringable
                {
                    public function __toString(): string;
                }
                \class_alias('Humbug\Stringable', 'Stringable', \false);
            }

            PHP,
    ),
];
