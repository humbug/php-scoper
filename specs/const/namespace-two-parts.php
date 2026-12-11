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
        title: 'Constant fetch of a namespaced constant with a two-part name in a namespace',
        exposeGlobalFunctions: true,
    ),

    'Constant fetch of a namespaced constant' => <<<'PHP'
        <?php

        namespace A;

        PHPUnit\DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        PHPUnit\DUMMY_CONST;

        PHP,

    'FQ constant fetch of a namespaced constant' => <<<'PHP'
        <?php

        namespace A;

        \PHPUnit\DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        \Humbug\PHPUnit\DUMMY_CONST;

        PHP,

    'Constant fetch of a namespaced constant with another namespaced constant exposed' => SpecWithConfig::create(
        exposeConstants: ['PHPUnit\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            PHPUnit\DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            PHPUnit\DUMMY_CONST;

            PHP,
    ),

    'FQ constant fetch of an exposed namespaced constant' => SpecWithConfig::create(
        exposeConstants: ['PHPUnit\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            \PHPUnit\DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            \PHPUnit\DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of an exposed namespaced constant with a qualified name relative to the current namespace' => SpecWithConfig::create(
        exposeConstants: ['A\PHPUnit\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            echo PHPUnit\DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            echo \A\PHPUnit\DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of an excluded namespaced constant with a qualified name relative to the current namespace' => SpecWithConfig::create(
        excludeConstants: ['A\PHPUnit\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            echo PHPUnit\DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            echo \A\PHPUnit\DUMMY_CONST;

            PHP,
    ),
];
