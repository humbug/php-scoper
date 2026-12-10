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
        title: 'Declaration of a class extending another class',
    ),

    'Declaration of a class extending a class in the global scope' => <<<'PHP'
        <?php

        class A {
            public function a() {}
        }

        class B extends A implements Iterator {
        }
        ----
        <?php

        namespace Humbug;

        class A {
            public function a() {}
        }
        class B extends A implements \Iterator {
        }

        PHP,

    'Declaration of a class extending a class in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        use Iterator;

        class A {
            public function a() {}
        }

        class B extends A implements Iterator {
        }
        ----
        <?php

        namespace Humbug\Foo;

        use Iterator;

        class A {
            public function a() {}
        }

        class B extends A implements Iterator {
        }

        PHP,

    'Declaration of an exposed namespaced class extending a class' => SpecWithConfig::create(
        exposeClasses: ['Foo\B'],
        expectedRecordedClasses: [
            ['Foo\B', 'Humbug\Foo\B'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public function a() {}
            }

            class B extends A {
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public function a() {}
            }

            class B extends A {
            }
            \class_alias('Humbug\Foo\B', 'Foo\B', \false);

            PHP,
    ),

    'Declaration of a class extending a class of another namespace imported with a use statement' => <<<'PHP'
        <?php

        namespace Foo;

        class A {
            public function a() {}
        }

        namespace Bar;

        use Foo\A;

        class B extends A {
        }
        ----
        <?php

        namespace Humbug\Foo;

        class A {
            public function a() {}
        }

        namespace Humbug\Bar;

        use Humbug\Foo\A;

        class B extends A {
        }

        PHP,

    'Declaration of a class extending a FQ class of another namespace' => <<<'PHP'
        <?php

        namespace Foo;

        class A {
            public function a() {}
        }

        namespace Bar;

        class B extends \Foo\A {
        }
        ----
        <?php

        namespace Humbug\Foo;

        class A {
            public function a() {}
        }

        namespace Humbug\Bar;

        class B extends \Humbug\Foo\A {
        }

        PHP,

    'Declaration of a class extending an exposed namespaced class in the global scope' => SpecWithConfig::create(
        exposeClasses: ['Lib\Exposed'],
        spec: <<<'PHP'
            <?php

            class A extends Lib\Exposed implements Countable, JsonSerializable {}
            ----
            <?php

            namespace Humbug;

            class A extends \Humbug\Lib\Exposed implements \Countable, \JsonSerializable {}

            PHP,
    ),

    'Declaration of classes extending exposed, excluded and internal classes in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Lib\Exposed'],
        excludeClasses: ['Lib\Excluded', 'Lib\ExcludedInterface'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Lib\Exposed;

            class A extends Exposed {}
            class B extends \Lib\Excluded implements \Countable, Countable {}
            class C extends \Lib\Exposed {}
            interface I extends \Lib\ExcludedInterface, \Traversable {}
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\Lib\Exposed;

            class A extends Exposed {}
            class B extends \Lib\Excluded implements \Countable, Countable {}
            class C extends \Humbug\Lib\Exposed {}
            interface I extends \Lib\ExcludedInterface, \Traversable {}

            PHP,
    ),
];
