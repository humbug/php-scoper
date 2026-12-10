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
        title: 'Function call of a namespaced function with a two-part name in the global scope',
    ),

    'Function call of a namespaced function' => <<<'PHP'
        <?php

        PHPUnit\main();
        ----
        <?php

        namespace Humbug;

        PHPUnit\main();

        PHP,

    'FQ function call of a namespaced function' => <<<'PHP'
        <?php

        \PHPUnit\main();
        ----
        <?php

        namespace Humbug;

        \Humbug\PHPUnit\main();

        PHP,

    'Function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['PHPUnit\main'],
        expectedRecordedFunctions: [
            ['PHPUnit\main', 'Humbug\PHPUnit\main'],
        ],
        spec: <<<'PHP'
            <?php

            PHPUnit\main();
            ----
            <?php

            namespace Humbug;

            \Humbug\PHPUnit\main();

            PHP,
    ),

    'FQ function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['PHPUnit\main'],
        expectedRecordedFunctions: [
            ['PHPUnit\main', 'Humbug\PHPUnit\main'],
        ],
        spec: <<<'PHP'
            <?php

            \PHPUnit\main();
            ----
            <?php

            namespace Humbug;

            \Humbug\PHPUnit\main();

            PHP,
    ),
];
