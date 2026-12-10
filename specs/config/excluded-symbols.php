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
        title: 'Excluded symbols',
    ),

    'Use statements of global symbols that are not excluded' => <<<'PHP'
        <?php

        use Foo;
        use const BAR;
        use function baz;

        ----
        <?php

        namespace Humbug;

        use Humbug\Foo;
        use const Humbug\BAR;
        use function Humbug\baz;

        PHP,

    'Use statements of global symbols that are not excluded with the global classes, functions and constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            use Foo;
            use const BAR;
            use function baz;

            ----
            <?php

            namespace Humbug;

            use Humbug\Foo;
            use const BAR;
            use function Humbug\baz;

            PHP,
    ),

    'Use statements of excluded global symbols' => SpecWithConfig::create(
        excludeClasses: ['Foo'],
        excludeFunctions: ['baz'],
        excludeConstants: ['BAR'],
        spec: <<<'PHP'
            <?php

            use Foo;
            use const BAR;
            use function baz;

            ----
            <?php

            namespace Humbug;

            use Foo;
            use const BAR;
            use function baz;

            PHP,
    ),

    'Excluded global constant fetched in a namespace' => SpecWithConfig::create(
        excludeConstants: ['WP_DEBUG'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            if (defined('WP_DEBUG')) {
                echo WP_DEBUG;
            }

            ----
            <?php

            namespace Humbug\Acme;

            if (defined('WP_DEBUG')) {
                echo WP_DEBUG;
            }

            PHP,
    ),
];
