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
        title: 'Constant fetch of a namespaced constant with a two-part name partially imported with a use statement in the global scope',
        exposeGlobalFunctions: true,
    ),

    'Constant fetch of a namespaced constant partially imported with a use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo;

        Foo\DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo;
        Foo\DUMMY_CONST;

        PHP,

    'FQ constant call on an imported single-level namespace' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            const DUMMY_CONST = '';
        }

        namespace {
            use Foo;

            \Foo\DUMMY_CONST;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\Foo {
            const DUMMY_CONST = '';
        }

        namespace Humbug {
            use Humbug\Foo;

            \Humbug\Foo\DUMMY_CONST;
        }

        PHP,

    'Constant fetch of an exposed namespaced constant partially imported with a use statement' => SpecWithConfig::create(
        exposeConstants: ['Foo\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace Foo {
                const DUMMY_CONST = '';
            }

            namespace {
                use Foo;

                Foo\DUMMY_CONST;
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\Foo {
                \define('Foo\DUMMY_CONST', '');
            }

            namespace Humbug {
                use Humbug\Foo;

                \Foo\DUMMY_CONST;
            }

            PHP,
    ),
];
