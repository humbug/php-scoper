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

// https://wiki.php.net/rfc/readonly_property_defaults
return [
    'meta' => new Meta(
        title: 'Declaration of readonly properties with a default value (PHP 8.6)',
    ),

    'Declaration of readonly properties with a default value in the global scope' => <<<'PHP'
        <?php

        final class Config
        {
            public readonly int $max = PHP_INT_MAX;
            public readonly Status $status = Status::Active;
            public readonly string $cls = \X\Status::class;
            public readonly \SortDirection $dir = SortDirection::Ascending;
        }

        ----
        <?php

        namespace Humbug;

        final class Config
        {
            public readonly int $max = \PHP_INT_MAX;
            public readonly Status $status = Status::Active;
            public readonly string $cls = \Humbug\X\Status::class;
            public readonly \SortDirection $dir = \SortDirection::Ascending;
        }

        PHP,

    'Declaration of readonly properties with a default value in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Status;

        final class Config
        {
            public readonly int $max = \PHP_INT_MAX;
            public readonly string $sep = DIRECTORY_SEPARATOR;
            public readonly Status $status = Status::Active;
            public readonly string $cls = Status::class;
            protected readonly array $classes = [\X\Y::class, Z::DEFAULT];
            public readonly int $limit = LIMIT;
            public readonly \SortDirection $dir = \SortDirection::Ascending;
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Status;

        final class Config
        {
            public readonly int $max = \PHP_INT_MAX;
            public readonly string $sep = DIRECTORY_SEPARATOR;
            public readonly Status $status = Status::Active;
            public readonly string $cls = Status::class;
            protected readonly array $classes = [\Humbug\X\Y::class, Z::DEFAULT];
            public readonly int $limit = LIMIT;
            public readonly \SortDirection $dir = \SortDirection::Ascending;
        }

        PHP,

    'Declaration of a readonly class with a property default value' => <<<'PHP'
        <?php

        namespace Acme;

        readonly class Config
        {
            public Status $status = \X\Status::Active;
        }

        ----
        <?php

        namespace Humbug\Acme;

        readonly class Config
        {
            public Status $status = \Humbug\X\Status::Active;
        }

        PHP,
];
