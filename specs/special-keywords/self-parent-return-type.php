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
        title: 'Self and parent keywords as return types',
    ),

    'Self and parent return types in classes declared in the global scope' => <<<'PHP'
        <?php

        class A {
            protected $name;
            public function __construct(string $name)
            {
                $this->name = $name;
            }
            public function normalize(): self
            {
                $instance = clone $this;
                $instance->name = \strtolower($this->name);
                return $instance;
            }
            public function getName(): string
            {
                return $this->name;
            }
        }

        class B extends A {

            public function normalize(): parent
            {
                $instance = clone $this;
                $instance->name = \strtoupper($this->name);
                return $instance;
            }
        }

        echo (new B('yo'))->normalize()->getName().PHP_EOL;

        ----
        <?php

        namespace Humbug;

        class A {
            protected $name;
            public function __construct(string $name)
            {
                $this->name = $name;
            }
            public function normalize(): self
            {
                $instance = clone $this;
                $instance->name = \strtolower($this->name);
                return $instance;
            }
            public function getName(): string
            {
                return $this->name;
            }
        }
        class B extends A {

            public function normalize(): parent
            {
                $instance = clone $this;
                $instance->name = \strtoupper($this->name);
                return $instance;
            }
        }
        echo (new B('yo'))->normalize()->getName().\PHP_EOL;

        PHP,

    'Self and parent return types in classes declared in a namespace and imported with a use statement in the global scope' => <<<'PHP'
        <?php

        namespace Foo {
            class A {
                protected $name;
                public function __construct(string $name)
                {
                    $this->name = $name;
                }
                public function normalize(): self
                {
                    $instance = clone $this;
                    $instance->name = \strtolower($this->name);
                    return $instance;
                }
                public function getName(): string
                {
                    return $this->name;
                }
            }

            class B extends A {
                public function normalize(): parent
                {
                    $instance = clone $this;
                    $instance->name = strtoupper($this->name);
                    return $instance;
                }
            }
        }

        namespace {
            use Foo\B;

            echo (new B('yo'))->normalize()->getName().PHP_EOL;
        }

        ----
        <?php

        namespace Humbug\Foo {
            class A {
                protected $name;
                public function __construct(string $name)
                {
                    $this->name = $name;
                }
                public function normalize(): self
                {
                    $instance = clone $this;
                    $instance->name = \strtolower($this->name);
                    return $instance;
                }
                public function getName(): string
                {
                    return $this->name;
                }
            }

            class B extends A {
                public function normalize(): parent
                {
                    $instance = clone $this;
                    $instance->name = strtoupper($this->name);
                    return $instance;
                }
            }
        }

        namespace Humbug {
            use Humbug\Foo\B;

            echo (new B('yo'))->normalize()->getName().\PHP_EOL;
        }

        PHP,
];
