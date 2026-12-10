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
        title: 'Function call of a global function imported with an aliased use statement in a namespace',
    ),

    'Function call of a global function imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace X;

        use function main as foo;

        foo();
        ----
        <?php

        namespace Humbug\X;

        use function Humbug\main as foo;

        foo();

        PHP,

    'FQ function call of a global function with the same name as an alias' => <<<'PHP'
        <?php

        namespace X;

        use function main as foo;

        \foo();
        ----
        <?php

        namespace Humbug\X;

        use function Humbug\main as foo;

        \Humbug\foo();

        PHP,

    'Function call of an internal function imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Acme;

        use function is_array as isArray;

        $x = isArray([]);
        ----
        <?php

        namespace Humbug\Acme;

        use function is_array as isArray;

        $x = isArray([]);

        PHP,

    'Function call of an excluded function imported with an aliased use statement' => SpecWithConfig::create(
        excludeFunctions: ['main'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use function main as foo;

            foo();
            ----
            <?php

            namespace Humbug\X;

            use function main as foo;

            foo();

            PHP,
    ),
];
