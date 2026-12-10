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

return [
    'meta' => new Meta(
        title: 'Self, static and parent keywords on methods',
    ),

    'Keywords in classes declared in the global scope' => <<<'PHP'
        <?php

        class A {
            private $name;

            public function __construct(string $name) {
                $this->name = $name;
            }

            public static function who() {
                echo __METHOD__.PHP_EOL;
            }

            public static function test() {
                self::who();
                static::who();
            }

            public function getName(): string {
                return $this->name;
            }

            public function create(): self {
                return new static();
                return new self();
                return parent::create();
            }

            public function with(self $arg): self {
                return $arg;
            }
        }

        class B extends A {
            public function __construct(string $name) {
                parent::__construct($name);
            }

            public static function who() {
                echo __METHOD__.PHP_EOL;
            }
        }

        B::test();
        echo (new B('yo'))->getName().PHP_EOL;

        ----
        <?php

        namespace Humbug;

        class A {
            private $name;

            public function __construct(string $name) {
                $this->name = $name;
            }

            public static function who() {
                echo __METHOD__.\PHP_EOL;
            }

            public static function test() {
                self::who();
                static::who();
            }

            public function getName(): string {
                return $this->name;
            }

            public function create(): self {
                return new static();
                return new self();
                return parent::create();
            }

            public function with(self $arg): self {
                return $arg;
            }
        }
        class B extends A {
            public function __construct(string $name) {
                parent::__construct($name);
            }

            public static function who() {
                echo __METHOD__.\PHP_EOL;
            }
        }
        B::test();
        echo (new B('yo'))->getName().\PHP_EOL;

        PHP,

    'Keywords in classes declared in a namespace and imported with a use statement in the global scope' => <<<'PHP'
        <?php

        namespace Foo {
            class A {
                private $name;

                public function __construct(string $name) {
                    $this->name = $name;
                }

                public static function who() {
                    echo __METHOD__.PHP_EOL;
                }

                public static function test() {
                    self::who();
                    static::who();
                }

                public function getName(): string {
                    return $this->name;
                }

                public function create(): self {
                    return new static();
                    return new self();
                    return parent::create();
                }

                public function with(self $arg): self {
                    return $arg;
                }
            }

            class B extends A {
                public function __construct(string $name) {
                    parent::__construct($name);
                }

                public static function who() {
                    echo __METHOD__.PHP_EOL;
                }
            }
        }

        namespace {
            use Foo\B;

            B::test();
            echo (new B('yo'))->getName().PHP_EOL;
        }

        ----
        <?php

        namespace Humbug\Foo {
            class A {
                private $name;

                public function __construct(string $name) {
                    $this->name = $name;
                }

                public static function who() {
                    echo __METHOD__.PHP_EOL;
                }

                public static function test() {
                    self::who();
                    static::who();
                }

                public function getName(): string {
                    return $this->name;
                }

                public function create(): self {
                    return new static();
                    return new self();
                    return parent::create();
                }

                public function with(self $arg): self {
                    return $arg;
                }
            }

            class B extends A {
                public function __construct(string $name) {
                    parent::__construct($name);
                }

                public static function who() {
                    echo __METHOD__.PHP_EOL;
                }
            }
        }

        namespace Humbug {
            use Humbug\Foo\B;

            B::test();
            echo (new B('yo'))->getName().\PHP_EOL;
        }

        PHP,

    'Usage of the keywords written in another case' => <<<'PHP'
        <?php

        namespace Acme;

        class A extends B {
            public function f(SELF $a, ?Self $b, PARENT $c): STATIC {
                new SELF();
                new Parent();
                Static::foo();
                $a instanceof STATIC;

                return Parent::class;
            }
        }
        ----
        <?php

        namespace Humbug\Acme;

        class A extends B {
            public function f(SELF $a, ?Self $b, PARENT $c): STATIC {
                new SELF();
                new Parent();
                Static::foo();
                $a instanceof STATIC;

                return Parent::class;
            }
        }

        PHP,
];
