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
        title: 'Function call of internal functions and of functions named like them',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'Function call of an internal function in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x = is_array([]);

        ----
        <?php

        namespace Humbug\Acme;

        $x = is_array([]);

        PHP,

    'Function call of a namespaced function named like an internal function imported with a use statement' => <<<'PHP'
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

    'FQ function call of a namespaced function named like an internal function' => <<<'PHP'
        <?php

        namespace Acme;

        $x = \Acme\is_array([]);
        ----
        <?php

        namespace Humbug\Acme;

        $x = \Humbug\Acme\is_array([]);

        PHP,
];
