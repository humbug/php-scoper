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
        title: 'Constant fetch of a constant imported with a use statement in a namespace',
    ),

    'Constant fetch of a global constant imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use const DUMMY_CONST;

        DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\DUMMY_CONST;

        DUMMY_CONST;

        PHP,

    'FQ constant fetch of a global constant imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use const DUMMY_CONST;

        \DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\DUMMY_CONST;

        \Humbug\DUMMY_CONST;

        PHP,

    'FQ constant fetch of an exposed global constant imported with a use statement' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            use const DUMMY_CONST;

            \DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            use const DUMMY_CONST;

            \DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of an exposed global constant imported with a use statement' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            use const DUMMY_CONST;

            DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            use const DUMMY_CONST;

            DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of a constant of an exposed namespace imported with a use statement' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use const Acme\FOO;

            FOO;
            ----
            <?php

            namespace Humbug\X;

            use const Acme\FOO;

            FOO;

            PHP,
    ),
];
