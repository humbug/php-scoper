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
        title: 'Function call of a global function imported with a use statement in a namespace',
    ),

    'Function call of a global function imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use function main;

        main();
        ----
        <?php

        namespace Humbug\A;

        use function Humbug\main;

        main();

        PHP,

    'FQ function call of a global function imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use function main;

        \main();
        ----
        <?php

        namespace Humbug\A;

        use function Humbug\main;

        \Humbug\main();

        PHP,

    'Function call of a namespaced function named like an internal function imported with a use statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use function Acme\is_array;

            $x = is_array([]);
            ----
            <?php

            namespace Humbug\Acme;

            use function Humbug\Acme\is_array;

            $x = is_array([]);

            PHP,
    ),
];
