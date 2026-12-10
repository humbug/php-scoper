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
        title: 'Function call of a global function in a namespace',
        exposeGlobalConstants: true,
    ),

    // We don't do anything as there is no ways to distinguish between a namespaced function call
    // from the same namespace and a function registered in the global scope
    'Function call of a global function' => <<<'PHP'
        <?php

        namespace X;

        main();
        ----
        <?php

        namespace Humbug\X;

        main();

        PHP,

    'FQ function call of a global function' => <<<'PHP'
        <?php

        namespace X;

        \main();
        ----
        <?php

        namespace Humbug\X;

        \Humbug\main();

        PHP,

    'Function call of an exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['foo'],
        spec: <<<'PHP'
            <?php

            namespace A;

            foo();
            ----
            <?php

            namespace Humbug\A;

            foo();

            PHP,
    ),
];
