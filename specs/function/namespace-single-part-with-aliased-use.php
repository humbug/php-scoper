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
];
