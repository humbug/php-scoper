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
        title: 'Function call of a namespaced function with a two-part name partially imported with a use statement in the global scope',
    ),

    'Function call of a namespaced function partially imported with a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        Foo\main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        Foo\main();

        PHP,

    'FQ namespaced function call imported with a partial use statement in the global scope' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        \Foo\main();
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        \Humbug\Foo\main();

        PHP,

    'Function call of an exposed namespaced function partially imported with a use statement' => SpecWithConfig::create(
        exposeFunctions: ['Foo\main'],
        expectedRecordedFunctions: [
            ['Foo\main', 'Humbug\Foo\main'],
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace Foo {
                function main() {}
            }

            namespace {
                use Foo;

                Foo\main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\Foo {
                function main() {}
            }

            namespace Humbug {
                use Humbug\Foo;

                Foo\main();
            }

            PHP,
    ),
];
