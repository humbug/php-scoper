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
        title: 'Function call of a global function imported with an aliased use statement in the global scope',
    ),

    'Function call of a global function imported with an aliased use statement' => <<<'PHP'
        <?php

        use function main as foo;

        foo();
        ----
        <?php

        namespace Humbug;

        use function Humbug\main as foo;
        foo();

        PHP,

    'Function call of a global function imported with an aliased use statement with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            use function main as foo;

            foo();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main as foo;
            foo();

            PHP,
    ),

    'FQ function call of a global function with the same name as an alias' => <<<'PHP'
        <?php

        use function main as foo;

        \foo();
        ----
        <?php

        namespace Humbug;

        use function Humbug\main as foo;
        \Humbug\foo();

        PHP,

    'FQ function call of a global function with the same name as an alias with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
        spec: <<<'PHP'
            <?php

            use function main as foo;

            \foo();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main as foo;
            \Humbug\foo();

            PHP,
    ),

    'Function call of an exposed global function imported with an aliased use statement' => SpecWithConfig::create(
        exposeFunctions: ['main'],
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            use function main as foo;

            foo();
            ----
            <?php

            namespace Humbug;

            use function Humbug\main as foo;
            foo();

            PHP,
    ),
];
