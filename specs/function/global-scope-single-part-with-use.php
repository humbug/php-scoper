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
        title: 'Function call of a global function imported with a use statement in the global scope',
    ),

    'Function call of a global function imported with a use statement' => <<<'PHP'
        <?php

        use function main;

        main();
        ----
        <?php

        namespace Humbug;

        use function Humbug\main;
        main();

        PHP,

    'Uppercase function call of a global function imported with a use statement' => <<<'PHP'
        <?php

        use function main;

        MAIN();
        ----
        <?php

        namespace Humbug;

        use function Humbug\main;
        MAIN();

        PHP,

    'Function call of a global function imported with a use statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            use function main;

            main();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main;
            main();

            PHP,
    ),

    'FQ function call of a global function imported with a use statement' => <<<'PHP'
        <?php

        use function main;

        \main();
        ----
        <?php

        namespace Humbug;

        use function Humbug\main;
        \Humbug\main();

        PHP,

    'FQ function call of a global function imported with a use statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            use function main;

            \main();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main;
            \Humbug\main();

            PHP,
    ),

    'Uppercase FQ function call of a global function imported with a use statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['MAIN', 'Humbug\MAIN'],
        ],
        spec: <<<'PHP'
            <?php

            use function main;

            \MAIN();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main;
            \Humbug\MAIN();

            PHP,
    ),

    'Function call of an exposed global function imported with a use statement' => SpecWithConfig::create(
        exposeFunctions: ['main'],
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            use function main;

            main();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main;
            main();

            PHP,
    ),

    'Function call of an internal function imported with a use statement' => <<<'PHP'
        <?php

        use function is_array;

        is_array([]);
        ----
        <?php

        namespace Humbug;

        use function is_array;
        is_array([]);

        PHP,
];
