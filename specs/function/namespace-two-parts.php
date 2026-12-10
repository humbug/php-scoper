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
        title: 'Function call of a namespaced function with a two-part name in a namespace',
        exposeGlobalConstants: true,
    ),

    'Function call of a namespaced function' => <<<'PHP'
        <?php

        namespace X;

        PHPUnit\main();
        ----
        <?php

        namespace Humbug\X;

        PHPUnit\main();

        PHP,

    'FQ function call of a namespaced function' => <<<'PHP'
        <?php

        namespace X;

        \PHPUnit\main();
        ----
        <?php

        namespace Humbug\X;

        \Humbug\PHPUnit\main();

        PHP,

    'Function call of a namespaced function with another namespaced function exposed' => SpecWithConfig::create(
        exposeFunctions: ['PHPUnit\X\main'],
        // No function registered to the recorded symbols here since no FQ could be resolved
        spec: <<<'PHP'
            <?php

            namespace X;

            PHPUnit\main();
            ----
            <?php

            namespace Humbug\X;

            PHPUnit\main();

            PHP,
    ),

    'FQ function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['PHPUnit\main'],
        expectedRecordedFunctions: [
            ['PHPUnit\main', 'Humbug\PHPUnit\main'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X;

            \PHPUnit\main();
            ----
            <?php

            namespace Humbug\X;

            \Humbug\PHPUnit\main();

            PHP,
    ),

    'Function call of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['X\PHPUnit\main'],
        expectedRecordedFunctions: [
            ['X\PHPUnit\main', 'Humbug\X\PHPUnit\main'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X;

            PHPUnit\main();
            ----
            <?php

            namespace Humbug\X;

            PHPUnit\main();

            PHP,
    ),

    'FQ function call of a function of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X;

            \Acme\foo();
            ----
            <?php

            namespace Humbug\X;

            \Humbug\Acme\foo();

            PHP,
    ),

    'FQ function call of a function of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            \Acme\foo();
            ----
            <?php

            namespace Humbug\X;

            \Acme\foo();

            PHP,
    ),
];
