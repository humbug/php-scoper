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
        title: 'Function call of a namespaced function with a two-part name partially imported with an aliased use statement in the global scope',
    ),

    'Function call of a namespaced function partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            function main() {}
        }

        namespace {
            use Foo as X;

            X\main();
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
            use Humbug\Foo as X;

            X\main();
        }

        PHP,

    'FQ function call of a namespaced function whose first part is the same as an alias' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace X {
            function main() {}
        }

        namespace {
            use Foo as X;

            \X\main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\X {
            function main() {}
        }

        namespace Humbug {
            use Humbug\Foo as X;

            \Humbug\X\main();
        }

        PHP,

    'Function call of an exposed namespaced function partially imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo as X;

                X\main();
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
                use Humbug\Foo as X;

                X\main();
            }

            PHP,
    ),
    'Function call of an excluded namespaced function partially imported with an aliased use statement' => SpecWithConfig::create(
        excludeFunctions: ['Foo\main'],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo as X;

                X\main();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug {
                use Humbug\Foo as X;

                \Foo\main();
            }

            PHP,
    ),

    'Function call of an internal namespaced function partially imported with an aliased use statement' => <<<'PHP'
        <?php

        use Dom as D;

        D\import_simplexml($node);
        ----
        <?php

        namespace Humbug;

        use Humbug\Dom as D;
        \Dom\import_simplexml($node);

        PHP,
];
