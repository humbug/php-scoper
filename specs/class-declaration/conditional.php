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
        title: 'Conditional class declaration',
    ),

    'Declaration in the global namespace' => <<<'PHP'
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

    'Declaration of an exposed class in the global namespace' => SpecWithConfig::create(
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

    'Declaration in a namespace' => <<<'PHP'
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

    'Declaration of an exposed class' => SpecWithConfig::create(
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

    'Declaration of an internal class in a namespace' => SpecWithConfig::create(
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

    'Declaration of an excluded class in a namespace' => SpecWithConfig::create(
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

    'Declaration of a class in an excluded namespace' => SpecWithConfig::create(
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

    'Multiple declarations in different namespaces' => <<<'PHP'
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

    'Exposed class within an if block' => SpecWithConfig::create(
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

    'Exposed interface within an if block' => SpecWithConfig::create(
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

    'Exposed class within a nested if block' => SpecWithConfig::create(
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

    'Exposed class within an else' => SpecWithConfig::create(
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

    'Exposed class within an elseif' => SpecWithConfig::create(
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

    'Exposed class within a switch case' => SpecWithConfig::create(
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

    'Exposed class within a try statement' => SpecWithConfig::create(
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

    'Exposed class within a catch statement' => SpecWithConfig::create(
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

    'Exposed class within a finally statement' => SpecWithConfig::create(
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
];
