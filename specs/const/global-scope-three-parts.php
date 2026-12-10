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
        title: 'Constant fetch of a namespaced constant with a three-part name in the global scope',
    ),

    'Constant fetch of a namespaced constant' => <<<'PHP'
        <?php

        PHPUnit\Command\DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        \Humbug\PHPUnit\Command\DUMMY_CONST;

        PHP,

    'FQ constant fetch of a namespaced constant' => <<<'PHP'
        <?php

        \PHPUnit\Command\DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        \Humbug\PHPUnit\Command\DUMMY_CONST;

        PHP,

    'Constant fetch of an exposed namespaced constant' => SpecWithConfig::create(
        exposeConstants: ['PHPUnit\Command\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            PHPUnit\Command\DUMMY_CONST;
            ----
            <?php

            namespace Humbug;

            \PHPUnit\Command\DUMMY_CONST;

            PHP,
    ),
];
