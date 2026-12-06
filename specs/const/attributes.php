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

// https://wiki.php.net/rfc/attributes-on-constants
return [
    'meta' => new Meta(
        title: 'Attributes on constant declarations (PHP 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Attributes on constants in the global namespace' => <<<'PHP'
        <?php

        #[\Deprecated(since: '2.0')]
        const OLD = 1;

        #[Meta]
        #[\X\Other('x')]
        const CURRENT = 2;

        ----
        <?php

        namespace Humbug;

        #[\Deprecated(since: '2.0')]
        const OLD = 1;
        #[Meta]
        #[\Humbug\X\Other('x')]
        const CURRENT = 2;

        PHP,

    'Attributes on constants in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use Deprecated;
        use X\Meta;

        #[\Deprecated(since: '2.0')]
        const OLD = 1;

        #[Deprecated]
        const OLDER = 0;

        #[Meta]
        #[\X\Other('x')]
        const CURRENT = 2;

        ----
        <?php

        namespace Humbug\Acme;

        use Deprecated;
        use Humbug\X\Meta;
        #[\Deprecated(since: '2.0')]
        const OLD = 1;
        #[Deprecated]
        const OLDER = 0;
        #[Meta]
        #[\Humbug\X\Other('x')]
        const CURRENT = 2;

        PHP,
];
