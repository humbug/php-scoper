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
];
