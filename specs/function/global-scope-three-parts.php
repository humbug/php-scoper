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
        title: 'Function call of a namespaced function with a three-part name in the global scope',
    ),

    'Function call of a namespaced function' => <<<'PHP'
        <?php

        Foo\Bar\main();
        ----
        <?php

        namespace Humbug;

        Foo\Bar\main();

        PHP,

    'FQ function call of a namespaced function' => <<<'PHP'
        <?php

        \Foo\Bar\main();
        ----
        <?php

        namespace Humbug;

        \Humbug\Foo\Bar\main();

        PHP,

    'Function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Foo\Bar\main'],
        expectedRecordedFunctions: [
            ['Foo\Bar\main', 'Humbug\Foo\Bar\main'],
        ],
        spec: <<<'PHP'
            <?php

            Foo\Bar\main();
            ----
            <?php

            namespace Humbug;

            \Humbug\Foo\Bar\main();

            PHP,
    ),
];
