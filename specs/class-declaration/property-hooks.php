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
        title: 'Declaration of property hooks (PHP 8.4)',
    ),

    'Declaration of property hooks in the global scope' => <<<'PHP'
        <?php

        // https://stitcher.io/blog/new-in-php-84#property-hooks-rfc

        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return implode(', ', array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }
        }
        ----
        <?php

        namespace Humbug;

        // https://stitcher.io/blog/new-in-php-84#property-hooks-rfc
        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return \implode(', ', \array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }
        }

        PHP,

    'Declaration of property hooks in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['BookViewModel', 'Humbug\BookViewModel'],
        ],
        spec: <<<'PHP'
            <?php

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return implode(', ', array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }
            ----
            <?php

            namespace Humbug;

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return \implode(', ', \array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }
            \class_alias('Humbug\BookViewModel', 'BookViewModel', \false);

            PHP,
    ),

    'Declaration of property hooks in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return implode(', ', array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return implode(', ', array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }
        }

        PHP,

    'Declaration of property hooks in a namespace with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return implode(', ', array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }
            ----
            <?php

            namespace Humbug\Foo;

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return implode(', ', array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }

            PHP,
    ),

    'Declaration of property hooks in an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: [
            'Foo\BookViewModel',
            'Foo\Author',
        ],
        expectedRecordedClasses: [
            ['Foo\BookViewModel', 'Humbug\Foo\BookViewModel'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return implode(', ', array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }
            ----
            <?php

            namespace Humbug\Foo;

            class BookViewModel
            {
                public function __construct(
                    private array $authors,
                ) {}

                public string $credits {
                    get {
                        return implode(', ', array_map(
                            fn (Author $author) => $author->name,
                            $this->authors,
                        ));
                    }
                }

                public Author $mainAuthor {
                    set (Author $mainAuthor) {
                        $this->authors[] = $mainAuthor;
                        $this->mainAuthor = $mainAuthor;
                    }

                    get => $this->mainAuthor;
                }
            }
            \class_alias('Humbug\Foo\BookViewModel', 'Foo\BookViewModel', \false);

            PHP,
    ),

    'Declaration of property hooks with classes imported with use statements in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        use Bar\C;
        use DateTimeImmutable;

        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return implode(', ', array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }

            public \Baz\Author $secondAuthor {
                set (\Baz\Author $secondAuthor) {
                    $this->authors[] = $secondAuthor;
                    $this->secondAuthor = $secondAuthor;
                }

                get => $this->secondAuthor;
            }

            public C $thirdAuthor {
                set(C $thirdAuthor) {
                    $this->authors[] = $thirdAuthor;
                    $this->thirdAuthor = $thirdAuthor;
                }

                get => $this->thirdAuthor;
            }
        }
        ----
        <?php

        namespace Humbug\Foo;

        use Humbug\Bar\C;
        use DateTimeImmutable;

        class BookViewModel
        {
            public function __construct(
                private array $authors,
            ) {}

            public string $credits {
                get {
                    return implode(', ', array_map(
                        fn (Author $author) => $author->name,
                        $this->authors,
                    ));
                }
            }

            public Author $mainAuthor {
                set (Author $mainAuthor) {
                    $this->authors[] = $mainAuthor;
                    $this->mainAuthor = $mainAuthor;
                }

                get => $this->mainAuthor;
            }

            public \Humbug\Baz\Author $secondAuthor {
                set (\Humbug\Baz\Author $secondAuthor) {
                    $this->authors[] = $secondAuthor;
                    $this->secondAuthor = $secondAuthor;
                }

                get => $this->secondAuthor;
            }

            public C $thirdAuthor {
                set(C $thirdAuthor) {
                    $this->authors[] = $thirdAuthor;
                    $this->thirdAuthor = $thirdAuthor;
                }

                get => $this->thirdAuthor;
            }
        }

        PHP,

    'Declaration of hooks in an interface and on an abstract property' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Name;

        interface HasName
        {
            public Name $name { get; }
            public \X\Label $label { set; }
        }

        abstract class Base implements HasName
        {
            abstract public Name $name { get; }
            public \X\Label $label {
                set (\X\Label|string $value) => $this->label = $value;
            }
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Name;

        interface HasName
        {
            public Name $name { get; }
            public \Humbug\X\Label $label { set; }
        }

        abstract class Base implements HasName
        {
            abstract public Name $name { get; }
            public \Humbug\X\Label $label {
                set (\Humbug\X\Label|string $value) => $this->label = $value;
            }
        }

        PHP,

    'Declaration of hooks on promoted constructor properties' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Name;
        use function X\normalize;

        final class User
        {
            public function __construct(
                public Name $name {
                    set (Name|string $value) => $value instanceof Name ? $value : new Name($value);
                },
                public string $slug = '' {
                    set => normalize($value);
                },
                public \X\Email $email {
                    get => \X\Email::fromString($this->email);
                },
            ) {}
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Name;
        use function Humbug\X\normalize;

        final class User
        {
            public function __construct(
                public Name $name {
                    set (Name|string $value) => $value instanceof Name ? $value : new Name($value);
                },
                public string $slug = '' {
                    set => normalize($value);
                },
                public \Humbug\X\Email $email {
                    get => \Humbug\X\Email::fromString($this->email);
                },
            ) {}
        }

        PHP,

    'Declaration of hooks using symbols in their bodies in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Normalizer;
        use const X\SEPARATOR;

        class Base
        {
            public string $label = '';
        }

        final class User extends Base
        {
            public string $label = Normalizer::DEFAULT {
                #[\Deprecated]
                get => parent::$label::get() . SEPARATOR;
                final set => \X\trim($value);
            }

            public array $tags = [\X\Tag::DEFAULT] {
                &get => $this->tags;
            }

            public string $prop {
                #[Logged]
                get => __PROPERTY__ . \Acme\suffix() . \strlen($this->prop) . Normalizer::clean($this->prop);
                set {
                    if (!\X\is_valid($value)) {
                        throw new \InvalidArgumentException(INVALID_MESSAGE);
                    }

                    $this->prop = $value;
                }
            }
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Normalizer;
        use const Humbug\X\SEPARATOR;

        class Base
        {
            public string $label = '';
        }

        final class User extends Base
        {
            public string $label = Normalizer::DEFAULT {
                #[\Deprecated]
                get => parent::$label::get() . SEPARATOR;
                final set => \Humbug\X\trim($value);
            }

            public array $tags = [\Humbug\X\Tag::DEFAULT] {
                &get => $this->tags;
            }

            public string $prop {
                #[Logged]
                get => __PROPERTY__ . \Humbug\Acme\suffix() . \strlen($this->prop) . Normalizer::clean($this->prop);
                set {
                    if (!\Humbug\X\is_valid($value)) {
                        throw new \InvalidArgumentException(INVALID_MESSAGE);
                    }

                    $this->prop = $value;
                }
            }
        }

        PHP,

    'Declaration of hooks using symbols in their bodies in the global scope' => <<<'PHP'
        <?php

        final class User extends Base
        {
            public function __construct(
                public Name $name {
                    set (Name|string $value) => $value instanceof Name ? $value : new Name($value);
                },
            ) {}

            public string $label {
                get => parent::$label::get() . SEPARATOR . strlen($this->label) . Formatter::clean($this->label);
                set => normalize($value);
            }
        }

        ----
        <?php

        namespace Humbug;

        final class User extends Base
        {
            public function __construct(
                public Name $name {
                    set (Name|string $value) => $value instanceof Name ? $value : new Name($value);
                },
            ) {}

            public string $label {
                get => parent::$label::get() . \Humbug\SEPARATOR . \strlen($this->label) . Formatter::clean($this->label);
                set => normalize($value);
            }
        }

        PHP,
];
