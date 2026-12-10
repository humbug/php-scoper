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
        title: 'Declaration of typed properties',
    ),

    'Declaration of typed properties in the global scope' => <<<'PHP'
        <?php

        class A {
            public string $name;

            public ?self $instance = null;

            public static ?self $staticInstance = null;

            public ?B $foo;

            public function a() {}
        }
        ----
        <?php

        namespace Humbug;

        class A {
            public string $name;

            public ?self $instance = null;

            public static ?self $staticInstance = null;

            public ?B $foo;

            public function a() {}
        }

        PHP,

    'Declaration of typed properties in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            class A {
                public string $name;

                public ?B $foo;

                public function a() {}
            }
            ----
            <?php

            namespace Humbug;

            class A {
                public string $name;

                public ?B $foo;

                public function a() {}
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    'Declaration of typed properties in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        class A
        {
            public string $name;
            public ?self $instance = null;
            public static ?self $staticInstance = null;
            public ?B $foo;
            public function a()
            {
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        class A
        {
            public string $name;
            public ?self $instance = null;
            public static ?self $staticInstance = null;
            public ?B $foo;
            public function a()
            {
            }
        }

        PHP,

    'Declaration of typed properties in a namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public string $name;
                public ?B $foo;
                public function a() {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public string $name;
                public ?B $foo;
                public function a() {}
            }

            PHP,
    ),

    'Declaration of typed properties in an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: [
            'Foo\A',
            'Foo\B',
        ],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class A {
                public string $name;
                public ?B $foo;
                public function a() {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            class A {
                public string $name;
                public ?B $foo;
                public function a() {}
            }
            \class_alias('Humbug\Foo\A', 'Foo\A', \false);

            PHP,
    ),

    'Declaration of properties typed with classes imported with use statements in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        use Bar\C;
        use DateTimeImmutable;

        class A
        {
            public string $name;
            public ?B $foo;
            public ?C $foo;
            public ?DateTimeImmutable $bar;
            public ?Closure $baz;
            public function a()
            {
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        use Humbug\Bar\C;
        use DateTimeImmutable;

        class A
        {
            public string $name;
            public ?B $foo;
            public ?C $foo;
            public ?DateTimeImmutable $bar;
            public ?Closure $baz;
            public function a()
            {
            }
        }

        PHP,

    'Declaration of properties typed with internal and FQ classes in the global scope' => <<<'PHP'
        <?php

        class A {
            public ?Closure $a;
            public \DateTimeImmutable $b;
            public \Foo\Bar $c;
            public Foo\Bar $d;
        }
        ----
        <?php

        namespace Humbug;

        class A {
            public ?\Closure $a;
            public \DateTimeImmutable $b;
            public \Humbug\Foo\Bar $c;
            public Foo\Bar $d;
        }

        PHP,
];
