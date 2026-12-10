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
        title: 'Constant fetch of a global constant in a namespace',
    ),

    'Constant fetch of a global constant' => <<<'PHP'
        <?php

        namespace A;

        DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        DUMMY_CONST;

        PHP,

    // In theory this case CAN be wrong. There is however a very high chance it
    // is not as it implies having both A\DUMMY_CONST and DUMMY_CONST in the
    // codebase with only DUMMY_CONST exposed.
    'Constant fetch of an exposed global constant' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            \DUMMY_CONST;

            PHP,
    ),

    'FQ constant fetch of a global constant' => <<<'PHP'
        <?php

        namespace A;

        \DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        \Humbug\DUMMY_CONST;

        PHP,

    'FQ constant fetch of an exposed global constant' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            \DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            \DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of an excluded constant' => SpecWithConfig::create(
        excludeConstants: ['FOO'],
        spec: <<<'PHP'
            <?php

            namespace A;

            FOO;
            \FOO;
            ----
            <?php

            namespace Humbug\A;

            FOO;
            \FOO;

            PHP,
    ),
];
