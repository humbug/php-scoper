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

// https://wiki.php.net/rfc/attributes-on-constants
return [
    'meta' => new Meta(
        title: 'Attributes on constant declarations (PHP 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Declaration of constants with attributes in the global scope' => <<<'PHP'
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

    'Declaration of constants with attributes in a namespace' => <<<'PHP'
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

    // Known limitation: an exposed constant is declared with define(), which
    // cannot carry attributes, so they are dropped. PHP-Scoper logs a warning.
    // See docs/configuration.md#exposing-constants.
    'Declaration of a constant with attributes in the global scope with the global constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        spec: <<<'PHP'
            <?php

            #[\Deprecated(since: '2.0')]
            const OLD = 1;

            ----
            <?php

            namespace Humbug;

            \define('OLD', 1);

            PHP,
    ),

    'Declaration of an exposed constant with attributes in a namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\OLD'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            #[\Deprecated(since: '2.0')]
            const OLD = 1;

            #[\Deprecated(since: '2.0')]
            const KEPT = 1;

            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\OLD', 1);

            #[\Deprecated(since: '2.0')]
            const KEPT = 1;

            PHP,
    ),
];
