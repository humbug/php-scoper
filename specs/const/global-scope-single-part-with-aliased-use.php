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
        title: 'Constant fetch of a global constant imported with an aliased use statement in the global scope',
    ),

    'Constant fetch of a global constant imported with an aliased use statement' => <<<'PHP'
        <?php

        use const DUMMY_CONST as FOO;

        FOO;
        ----
        <?php

        namespace Humbug;

        use const Humbug\DUMMY_CONST as FOO;
        FOO;

        PHP,

    'Constant fetch of an exposed global constant imported with an aliased use statement' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            use const DUMMY_CONST as FOO;

            FOO;
            ----
            <?php

            namespace Humbug;

            use const DUMMY_CONST as FOO;
            FOO;

            PHP,
    ),

    'FQ constant fetch of a global constant with the same name as an alias' => <<<'PHP'
        <?php

        use const DUMMY_CONST as FOO;

        \FOO;
        ----
        <?php

        namespace Humbug;

        use const Humbug\DUMMY_CONST as FOO;
        \Humbug\FOO;

        PHP,

    'FQ constant fetch of a global constant imported with an aliased use statement' => <<<'PHP'
        <?php

        use const DUMMY_CONST as FOO;

        \DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        use const Humbug\DUMMY_CONST as FOO;
        \Humbug\DUMMY_CONST;

        PHP,
];
