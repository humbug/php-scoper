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
        title: 'Function call with a single-part name in a namespace',
    ),

    'Function call of a global function' => <<<'PHP'
        <?php

        namespace A;

        main();
        ----
        <?php

        namespace Humbug\A;

        main();

        PHP,

    'FQ function call of a global function' => <<<'PHP'
        <?php

        namespace A;

        \main();
        ----
        <?php

        namespace Humbug\A;

        \Humbug\main();

        PHP,

    'Function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\main'],
        expectedRecordedFunctions: [],   // Nothing registered here since the FQ could not be resolved
        spec: <<<'PHP'
            <?php

            namespace Acme;

            main();
            ----
            <?php

            namespace Humbug\Acme;

            main();

            PHP,
    ),
];
