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
        title: 'Function call of a namespaced function with a two-part name partially imported with an aliased use statement in a namespace',
    ),

    'Function call of a namespaced function partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace X;

        use Foo as A;

        A\main();
        ----
        <?php

        namespace Humbug\X;

        use Humbug\Foo as A;

        A\main();

        PHP,

    'Function call of an exposed namespaced function partially imported with an aliased use statement' => SpecWithConfig::create(
        exposeFunctions: ['Foo\main'],
        expectedRecordedFunctions: [
            ['Foo\main', 'Humbug\Foo\main'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Foo as A;

            A\main();
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Foo as A;

            A\main();

            PHP,
    ),
];
