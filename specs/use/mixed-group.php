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
        title: 'Mixed group use statements',
    ),

    'Mixed group use statement' => <<<'PHP'
        <?php

        use A\B\{C\D, function b\c, const D};

        D::class;
        c();
        D;

        ----
        <?php

        namespace Humbug;

        use Humbug\A\B\C\D;
        use function Humbug\A\B\b\c;
        use const Humbug\A\B\D;
        D::class;
        c();
        D;

        PHP,

    'Mixed group use statement of exposed symbols' => SpecWithConfig::create(
        exposeClasses: ['A\B\C\D'],
        exposeFunctions: ['A\B\b\c'],
        exposeConstants: ['A\B\D'],
        expectedRecordedFunctions: [
            ['A\B\b\c', 'Humbug\A\B\b\c'],
        ],
        spec: <<<'PHP'
            <?php

            use A\B\{C\D, function b\c, const D};

            D::class;
            c();
            D;
            ----
            <?php

            namespace Humbug;

            use Humbug\A\B\C\D;
            use function Humbug\A\B\b\c;
            use const A\B\D;
            D::class;
            c();
            \A\B\D;

            PHP,
    ),

    'Mixed group use statement of an excluded namespace in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['A\B'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use A\B\{C\D, function b\c, const D};
            ----
            <?php

            namespace Humbug\X;

            use A\B\C\D;
            use function A\B\b\c;
            use const A\B\D;

            PHP,
    ),
];
