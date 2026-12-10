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
        title: 'Anonymous class declaration',
    ),

    'Declaration of anonymous classes in the global scope' => <<<'PHP'
        <?php

        interface B {}
        interface C {}

        new class {
            public function test() {}
        };
        new class extends A implements B, C, Iterator {};
        new class() {
            public $foo;
        };
        new class($a, $b) extends A {
            use T;
        };

        class A {
            public function test() {
                return new class($this) extends A {
                    const A = 'B';
                };
            }
        }
        ----
        <?php

        namespace Humbug;

        interface B {}
        interface C {}
        new class {
            public function test() {}
        };
        new class extends A implements B, C, \Iterator {};
        new class() {
            public $foo;
        };
        new class($a, $b) extends A {
            use T;
        };
        class A {
            public function test() {
                return new class($this) extends A {
                    const A = 'B';
                };
            }
        }

        PHP,

    'Declaration of anonymous classes in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['B', 'Humbug\B'],
            ['C', 'Humbug\C'],
        ],
        spec: <<<'PHP'
            <?php

            interface B {}
            interface C {}

            new class {
                public function test() {}
            };
            new class extends A implements B, C, Iterator {};
            new class() {
                public $foo;
            };
            new class($a, $b) extends A {
                use T;
            };

            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
            ----
            <?php

            namespace Humbug;

            interface B {}
            \class_alias('Humbug\B', 'B', \false);
            interface C {}
            \class_alias('Humbug\C', 'C', \false);
            new class {
                public function test() {}
            };
            new class extends A implements B, C, \Iterator {};
            new class() {
                public $foo;
            };
            new class($a, $b) extends A {
                use T;
            };
            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    // TODO: with the global namespace excluded, global classes are not prefixed, so no `class_alias()` should be appended and nothing should be recorded.
    'Declaration of anonymous classes in the global scope with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['B', 'Humbug\B'],
            ['C', 'Humbug\C'],
        ],
        spec: <<<'PHP'
            <?php

            interface B {}
            interface C {}

            new class {
                public function test() {}
            };
            new class extends A implements B, C, Iterator {};
            new class() {
                public $foo;
            };
            new class($a, $b) extends A {
                use T;
            };

            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
            ----
            <?php

            namespace {
                interface B {}
                \class_alias('Humbug\B', 'B', \false);
                interface C {}
                \class_alias('Humbug\C', 'C', \false);
                new class {
                    public function test() {}
                };
                new class extends \A implements \B, \C, \Iterator {};
                new class() {
                    public $foo;
                };
                new class($a, $b) extends \A {
                    use \T;
                };
                class A {
                    public function test() {
                        return new class($this) extends \A {
                            const A = 'B';
                        };
                    }
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration of anonymous classes extending an exposed global class and implementing an exposed global interface in the global scope' => SpecWithConfig::create(
        exposeClasses: ['A', 'C'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
            ['C', 'Humbug\C'],
        ],
        spec: <<<'PHP'
            <?php

            interface B {}
            interface C {}

            new class {
                public function test() {}
            };
            new class extends A implements B, C, Iterator {};
            new class() {
                public $foo;
            };
            new class($a, $b) extends A {
                use T;
            };

            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
            ----
            <?php

            namespace Humbug;

            interface B {}
            interface C {}
            \class_alias('Humbug\C', 'C', \false);
            new class {
                public function test() {}
            };
            new class extends \Humbug\A implements B, \Humbug\C, \Iterator {};
            new class() {
                public $foo;
            };
            new class($a, $b) extends \Humbug\A {
                use T;
            };
            class A {
                public function test() {
                    return new class($this) extends \Humbug\A {
                        const A = 'B';
                    };
                }
            }
            \class_alias('Humbug\A', 'A', \false);

            PHP,
    ),

    'Declaration of anonymous classes in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        interface B {}
        interface C {}

        new class {
            public function test() {}
        };

        new class extends A implements B, C, \Iterator {};

        new class() {
            public $foo;
        };

        new class($a, $b) extends A {
            use T;
        };

        class A {
            public function test() {
                return new class($this) extends A {
                    const A = 'B';
                };
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        interface B {}
        interface C {}

        new class {
            public function test() {}
        };

        new class extends A implements B, C, \Iterator {};

        new class() {
            public $foo;
        };

        new class($a, $b) extends A {
            use T;
        };

        class A {
            public function test() {
                return new class($this) extends A {
                    const A = 'B';
                };
            }
        }

        PHP,

    'Declaration of anonymous classes in different namespaces' => <<<'PHP'
        <?php

        namespace {
            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
        }

        namespace Foo {
            use A;

            interface B {}
            interface C {}

            new class {
                public function test() {}
            };

            new class extends A implements B, C, \Iterator {};
        }

        namespace Bar {
            use A;

            new class() {
                public $foo;
            };

            new class($a, $b) extends A {
                use T;
            };
        }

        ----
        <?php

        namespace Humbug {
            class A {
                public function test() {
                    return new class($this) extends A {
                        const A = 'B';
                    };
                }
            }
        }

        namespace Humbug\Foo {
            use Humbug\A;

            interface B {}
            interface C {}

            new class {
                public function test() {}
            };

            new class extends A implements B, C, \Iterator {};
        }

        namespace Humbug\Bar {
            use Humbug\A;

            new class() {
                public $foo;
            };

            new class($a, $b) extends A {
                use T;
            };
        }

        PHP,

    'Declaration of anonymous classes extending an exposed namespaced class in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Lib\P'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            new class extends \Lib\P implements \Countable {};
            new #[\Lib\Attr] class {};
            ----
            <?php

            namespace Humbug\Acme;

            new class extends \Humbug\Lib\P implements \Countable {};
            new #[\Humbug\Lib\Attr] class {};

            PHP,
    ),
];
