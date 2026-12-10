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

// https://wiki.php.net/rfc/asymmetric-visibility-v2
// https://wiki.php.net/rfc/static-aviz
// https://wiki.php.net/rfc/final_promotion
return [
    'meta' => new Meta(
        title: 'Asymmetric visibility and final promoted properties (PHP 8.4 and 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Declaration of properties with asymmetric visibility in the global scope' => <<<'PHP'
        <?php

        final class User
        {
            public private(set) Name $name;
            public protected(set) ?\X\Email $email = null;
            public private(set) static Name $default;

            public function __construct(
                public private(set) Name $first,
                final public \X\Name $second,
            ) {}
        }

        ----
        <?php

        namespace Humbug;

        final class User
        {
            public private(set) Name $name;
            public protected(set) ?\Humbug\X\Email $email = null;
            public private(set) static Name $default;

            public function __construct(
                public private(set) Name $first,
                final public \Humbug\X\Name $second,
            ) {}
        }

        PHP,

    'Declaration of properties with asymmetric visibility in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Name;

        final class User
        {
            public private(set) Name $name;
            public protected(set) ?\X\Email $email = null;
            private(set) Name $alias;
            public private(set) static Name $default;
            protected protected(set) static int $count = 0;

            public function __construct(
                public private(set) Name $first,
                protected(set) readonly \X\Email $second,
                final public Name $third,
                final Name $fourth,
            ) {}
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Name;

        final class User
        {
            public private(set) Name $name;
            public protected(set) ?\Humbug\X\Email $email = null;
            private(set) Name $alias;
            public private(set) static Name $default;
            protected protected(set) static int $count = 0;

            public function __construct(
                public private(set) Name $first,
                protected(set) readonly \Humbug\X\Email $second,
                final public Name $third,
                final Name $fourth,
            ) {}
        }

        PHP,
];
