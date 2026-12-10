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
        title: 'Class declaration in conditional and nested statements',
    ),

    'Declaration of a class in an if statement in the global scope' => <<<'PHP'
        <?php

        if (true) {
            class A {}
        }
        ----
        <?php

        namespace Humbug;

        if (\true) {
            class A {}
        }

        PHP,

    'Declaration of an exposed global class in an if statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug;

            if (\true) {
                class A {}
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of a class in an if statement in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        if (true) {
            class A {}
        }
        ----
        <?php

        namespace Humbug\Foo;

        if (true) {
            class A {}
        }

        PHP,

    'Declaration of an exposed namespaced class in an if statement' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            if (true) {
                class A {}
                \class_alias('Humbug\Foo\A', 'Foo\A', \false);
            }

            PHP,
    ),

    'Declaration of an internal namespaced class in an if statement' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['Pdo\Mysql', 'Humbug\Pdo\Mysql'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Pdo;

            if (\PHP_VERSION_ID < 80400) {
                class Mysql extends \PDO {}
            }
            ----
            <?php

            namespace Humbug\Pdo;

            if (\PHP_VERSION_ID < 80400) {
                class Mysql extends \PDO {}
                \class_alias('Humbug\Pdo\Mysql', 'Pdo\Mysql', \false);
            }

            PHP,
    ),

    'Declaration of an excluded namespaced class in an if statement' => SpecWithConfig::create(
        excludeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            if (true) {
                class A {}
                \class_alias('Humbug\Foo\A', 'Foo\A', \false);
            }

            PHP,
    ),

    'Declaration of a class of an excluded namespace in an if statement' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }

            PHP,
    ),

    'Declaration of classes in if statements in different namespaces' => <<<'PHP'
        <?php

        namespace X {
            if (true) {
                class A {}
            }
        }

        namespace Y {
            if (true) {
                class B {}
            }
        }

        namespace Z {
            if (true) {
                class C {}
            }
        }
        ----
        <?php

        namespace Humbug\X {
            if (true) {
                class A {}
            }
        }

        namespace Humbug\Y {
            if (true) {
                class B {}
            }
        }

        namespace Humbug\Z {
            if (true) {
                class C {}
            }
        }

        PHP,

    'Declaration of an exposed global class with a method in an if statement with a variable condition' => SpecWithConfig::create(
        exposeClasses: ['A'],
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

    'Declaration of an exposed global interface in an if statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if ($condition) {
                interface A {
                    public function a();
                }
            }
            ----
            <?php

            namespace Humbug;

            if ($condition) {
                interface A {
                    public function a();
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an exposed global class in a nested if statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if ($condition) {
                if ($anotherCondition) {
                    class A {
                        public function a() {}
                    }
                }
            }
            ----
            <?php

            namespace Humbug;

            if ($condition) {
                if ($anotherCondition) {
                    class A {
                        public function a() {}
                    }
                    \class_alias('Humbug\A', 'A', \false);
                }
            }

            PHP,
    ),

    'Declaration of an exposed global class in an else statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if ($condition) {
            } else {
                class A {
                    public function a() {}
                }
            }
            ----
            <?php

            namespace Humbug;

            if ($condition) {
            } else {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an exposed global class in an elseif statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if ($condition) {
            } elseif ($anotherCondition) {
                class A {
                    public function a() {}
                }
            }
            ----
            <?php

            namespace Humbug;

            if ($condition) {
            } elseif ($anotherCondition) {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an exposed global class in switch cases' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            switch ($condition) {
                case $case1Condition:
                    class A {
                        public function a1() {}
                    }
                    break;

                case $case2Condition:
                    class A {
                        public function a2() {}
                    }
                    break;
            }
            ----
            <?php

            namespace Humbug;

            switch ($condition) {
                case $case1Condition:
                    class A {
                        public function a1() {}
                    }
                    \class_alias('Humbug\A', 'A', \false);
                    break;

                case $case2Condition:
                    class A {
                        public function a2() {}
                    }
                    \class_alias('Humbug\A', 'A', \false);
                    break;
            }

            PHP,
    ),

    'Declaration of an exposed global class in a try statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            try {
                class A {
                    public function a() {}
                }
            } catch (\Error) {
            }
            ----
            <?php

            namespace Humbug;

            try {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            } catch (\Error) {
            }

            PHP,
    ),

    'Declaration of an exposed global class in a catch statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            try {
            } catch (\Error) {
                class A {
                    public function a() {}
                }
            }
            ----
            <?php

            namespace Humbug;

            try {
            } catch (\Error) {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of an exposed global class in a finally statement' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            try {
            } finally {
                class A {
                    public function a() {}
                }
            }
            ----
            <?php

            namespace Humbug;

            try {
            } finally {
                class A {
                    public function a() {}
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of exposed global classes in a function, loops and a declare statement' => SpecWithConfig::create(
        exposeClasses: ['A', 'B', 'C', 'D', 'E'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['B', 'Humbug\B'],
            ['C', 'Humbug\C'],
            ['D', 'Humbug\D'],
            ['E', 'Humbug\E'],
        ],
        spec: <<<'PHP'
            <?php

            function f() {
                class A {}
            }
            while ($condition) {
                class B {}
            }
            foreach ($items as $item) {
                class C {}
            }
            do {
                class D {}
            } while ($condition);
            declare(ticks=1) {
                class E {}
            }
            ----
            <?php

            namespace Humbug;

            function f() {
                class A {}
                \class_alias('Humbug\A', 'A', \false);
            }
            while ($condition) {
                class B {}
                \class_alias('Humbug\B', 'B', \false);
            }
            foreach ($items as $item) {
                class C {}
                \class_alias('Humbug\C', 'C', \false);
            }
            do {
                class D {}
                \class_alias('Humbug\D', 'D', \false);
            } while ($condition);
            declare(ticks=1) {
                class E {}
                \class_alias('Humbug\E', 'E', \false);
            }

            PHP,
    ),
];
