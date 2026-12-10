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
        title: 'Enum declaration',
    ),

    'Declaration of an enum in the global scope' => <<<'PHP'
        <?php

        enum Status {
            case DRAFT;
            case PUBLISHED;
            case ARCHIVED;
        }

        ----
        <?php

        namespace Humbug;

        enum Status {
            case DRAFT;
            case PUBLISHED;
            case ARCHIVED;
        }

        PHP,

    'Declaration of an enum with methods in the global scope' => <<<'PHP'
        <?php

        enum Status {
            case DRAFT;
            case PUBLISHED;
            case ARCHIVED;

            public function color(): string {
                return match($this) {
                    Status::DRAFT => 'grey',
                    Status::PUBLISHED => 'green',
                    self::ARCHIVED => 'red',
                };
            }
        }

        ----
        <?php

        namespace Humbug;

        enum Status {
            case DRAFT;
            case PUBLISHED;
            case ARCHIVED;

            public function color(): string {
                return match($this) {
                    Status::DRAFT => 'grey',
                    Status::PUBLISHED => 'green',
                    self::ARCHIVED => 'red',
                };
            }
        }

        PHP,

    'Declaration of an enum implementing a global interface in the global scope' => <<<'PHP'
        <?php

        enum Status implements HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        ----
        <?php

        namespace Humbug;

        enum Status implements HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        PHP,

    'Declaration of an enum implementing an interface imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use App\Contracts\HasColor;

        enum Status: string implements HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\App\Contracts\HasColor;

        enum Status: string implements HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        PHP,

    'Declaration of an enum implementing a FQ interface in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        enum Status: string implements \App\Contracts\HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        ----
        <?php

        namespace Humbug\Acme;

        enum Status: string implements \Humbug\App\Contracts\HasColor {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        PHP,

    'Declaration of a class named Enum' => <<<'PHP'
        <?php

        class Enum {}

        ----
        <?php

        namespace Humbug;

        class Enum {}

        PHP,

    'Declaration of a backed enum in the global scope' => <<<'PHP'
        <?php

        enum Status: string {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        ----
        <?php

        namespace Humbug;

        enum Status: string {
            case DRAFT = 'draft';
            case PUBLISHED = 'published';
            case ARCHIVED = 'archived';
        }

        PHP,

    'Declaration of an excluded global enum' => SpecWithConfig::create(
        excludeClasses: ['Status'],
        expectedRecordedClasses: [
            ['Status', 'Humbug\Status'],
        ],
        spec: <<<'PHP'
            <?php

            enum Status {
                case DRAFT;
                case PUBLISHED;
                case ARCHIVED;
            }

            ----
            <?php

            namespace Humbug;

            enum Status {
                case DRAFT;
                case PUBLISHED;
                case ARCHIVED;
            }
            \class_alias('Humbug\Status', 'Status', \false);

            PHP,
    ),

    'Declaration of an exposed global enum' => SpecWithConfig::create(
        exposeClasses: ['Status'],
        expectedRecordedClasses: [
            ['Status', 'Humbug\Status'],
        ],
        spec: <<<'PHP'
            <?php

            enum Status {
                case DRAFT;
                case PUBLISHED;
                case ARCHIVED;
            }

            ----
            <?php

            namespace Humbug;

            enum Status {
                case DRAFT;
                case PUBLISHED;
                case ARCHIVED;
            }
            \class_alias('Humbug\Status', 'Status', \false);

            PHP,
    ),

    'Global enum imported with a use statement used as a promoted property type and in a class constant fetch passed to a new expression in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use Status;

        class BlogPost
        {
            public function __construct(
                public Status $status,
            ) {}
        }
        $post = new BlogPost(Status::DRAFT);

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\Status;

        class BlogPost
        {
            public function __construct(
                public Status $status,
            ) {}
        }
        $post = new BlogPost(Status::DRAFT);

        PHP,

    'Class constant fetch of a global enum imported with a use statement followed by a method call in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use Status;

        $status = Status::ARCHIVED;
        $status->color();

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\Status;

        $status = Status::ARCHIVED;
        $status->color();

        PHP,

    'Instanceof with a FQ namespaced enum in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $statusC instanceof \Post\Status;

        ----
        <?php

        namespace Humbug\Acme;

        $statusC instanceof \Humbug\Post\Status;

        PHP,

    'Static method call of an exposed namespaced enum imported with a use statement and instanceof with its FQ name in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Post\Status'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Post\Status;

            $status = Status::from('draft');
            $status instanceof \Post\Status;

            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\Post\Status;

            $status = Status::from('draft');
            $status instanceof \Humbug\Post\Status;

            PHP,
    ),

    'Static method call of an excluded namespaced enum imported with a use statement and instanceof with its FQ name in a namespace' => SpecWithConfig::create(
        excludeClasses: ['Post\Status'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Post\Status;

            $status = Status::from('draft');
            $status instanceof \Post\Status;

            ----
            <?php

            namespace Humbug\Acme;

            use Post\Status;

            $status = Status::from('draft');
            $status instanceof \Post\Status;

            PHP,
    ),

    'Declaration of an enum implementing an internal interface in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Status', 'Humbug\Status'],
        ],
        spec: <<<'PHP'
            <?php

            enum Status implements JsonSerializable {
                case A;

                public function jsonSerialize(): mixed {}
            }
            ----
            <?php

            namespace Humbug;

            enum Status implements \JsonSerializable {
                case A;

                public function jsonSerialize(): mixed {}
            }
            \class_alias('Humbug\Status', 'Status', \false);

            PHP,
    ),

    'Declaration of an exposed namespaced enum' => SpecWithConfig::create(
        exposeClasses: ['Acme\Status'],
        expectedRecordedClasses: [
            ['Acme\Status', 'Humbug\Acme\Status'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            enum Status: string implements \JsonSerializable {
                use T;

                const DEFAULT = self::Draft;

                case Draft = 'draft';
            }
            ----
            <?php

            namespace Humbug\Acme;

            enum Status: string implements \JsonSerializable {
                use T;

                const DEFAULT = self::Draft;

                case Draft = 'draft';
            }
            \class_alias('Humbug\Acme\Status', 'Acme\Status', \false);

            PHP,
    ),

    'Declaration of an enum of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        expectedRecordedClasses: [
            ['Acme\Status', 'Humbug\Acme\Status'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            enum Status {
                case A;
            }
            ----
            <?php

            namespace Humbug\Acme;

            enum Status {
                case A;
            }
            \class_alias('Humbug\Acme\Status', 'Acme\Status', \false);

            PHP,
    ),

    'Declaration of an enum of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            enum Status: string implements HasColor {
                case A = 'a';
            }
            ----
            <?php

            namespace Acme;

            enum Status: string implements \Acme\HasColor {
                case A = 'a';
            }

            PHP,
    ),

    'Declaration of an internal enum in an if statement' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['RoundingMode', 'Humbug\RoundingMode'],
        ],
        spec: <<<'PHP'
            <?php

            if (!enum_exists('RoundingMode')) {
                enum RoundingMode {
                    case HalfAwayFromZero;
                }
            }
            ----
            <?php

            namespace Humbug;

            if (!\enum_exists('RoundingMode')) {
                enum RoundingMode {
                    case HalfAwayFromZero;
                }
                \class_alias('Humbug\RoundingMode', 'RoundingMode', \false);
            }

            PHP,
    ),

    // TODO: `string` is the backing type of the enum, not a class: only `Status` should be recorded.
    'Declaration of a backed enum in the global scope with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Status', 'Humbug\Status'],
            ['string', 'Humbug\string'],
        ],
        spec: <<<'PHP'
            <?php

            enum Status: string {
                case Draft = 'draft';
            }
            ----
            <?php

            namespace Humbug;

            enum Status: string {
                case Draft = 'draft';
            }
            \class_alias('Humbug\Status', 'Status', \false);

            PHP,
    ),

    'Declaration of an enum in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        enum Status {
            case Draft;
            case Published;
        }
        ----
        <?php

        namespace Humbug\Acme;

        enum Status {
            case Draft;
            case Published;
        }

        PHP,

    'Declaration of a backed enum in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        enum Status: string {
            case Draft = 'draft';
            case Published = 'published';
        }
        ----
        <?php

        namespace Humbug\Acme;

        enum Status: string {
            case Draft = 'draft';
            case Published = 'published';
        }

        PHP,
];
