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
        title: 'Constant fetch of a constant imported with an aliased use statement in a namespace',
    ),

    'Constant fetch of a global constant imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace A;

        use const DUMMY_CONST as FOO;

        FOO;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\DUMMY_CONST as FOO;

        FOO;

        PHP,

    'FQ constant fetch of a global constant with the same name as an alias' => <<<'PHP'
        <?php

        namespace A;

        use const DUMMY_CONST as FOO;

        \FOO;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\DUMMY_CONST as FOO;

        \Humbug\FOO;

        PHP,

    'FQ constant fetch of a global constant with the same name as the alias of an exposed constant' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            use const DUMMY_CONST as FOO;

            \FOO;
            ----
            <?php

            namespace Humbug\A;

            use const DUMMY_CONST as FOO;

            \Humbug\FOO;

            PHP,
    ),

    'Constant fetch of an exposed global constant imported with an aliased use statement' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            use const DUMMY_CONST as FOO;

            FOO;
            ----
            <?php

            namespace Humbug\A;

            use const DUMMY_CONST as FOO;

            FOO;

            PHP,
    ),

    'Constant fetch of a constant of an excluded namespace imported with an aliased use statement' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use const Acme\FOO as BAR;

            BAR;
            ----
            <?php

            namespace Humbug\X;

            use const Acme\FOO as BAR;

            BAR;

            PHP,
    ),

    'Constant fetch of a constant of an exposed namespace imported with an aliased use statement' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use const Acme\FOO as BAR;

            BAR;
            ----
            <?php

            namespace Humbug\X;

            use const Acme\FOO as BAR;

            BAR;

            PHP,
    ),

    'FQ constant fetch of a global constant imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace A;

        use const DUMMY_CONST as FOO;

        \DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\DUMMY_CONST as FOO;

        \Humbug\DUMMY_CONST;

        PHP,
];
