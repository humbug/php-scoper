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
        title: 'Constant fetch of a namespaced constant with a two-part name partially imported with an aliased use statement in the global scope',
    ),

    'Constant fetch of a namespaced constant partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace Foo {
            const DUMMY_CONST = '';
        }

        namespace {
            use Foo as A;

            A\DUMMY_CONST;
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
            use Humbug\Foo as A;

            A\DUMMY_CONST;
        }

        PHP,

    'FQ constant fetch of a namespaced constant whose first part is the same as an alias' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            const DUMMY_CONST = '';
        }

        namespace {
            use Foo as A;

            \A\DUMMY_CONST;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            const DUMMY_CONST = '';
        }

        namespace Humbug {
            use Humbug\Foo as A;

            \Humbug\A\DUMMY_CONST;
        }

        PHP,

    'Constant fetch of an exposed namespaced constant partially imported with an aliased use statement' => SpecWithConfig::create(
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
                use Foo as A;

                A\DUMMY_CONST;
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
                use Humbug\Foo as A;

                \Foo\DUMMY_CONST;
            }

            PHP,
    ),
    'Constant fetch of an excluded namespaced constant partially imported with an aliased use statement' => SpecWithConfig::create(
        excludeConstants: ['Foo\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace {
                use Foo as A;

                A\DUMMY_CONST;
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug {
                use Humbug\Foo as A;

                \Foo\DUMMY_CONST;
            }

            PHP,
    ),

    'Constant fetch of an internal namespaced constant partially imported with an aliased use statement' => <<<'PHP'
        <?php

        use Dom as D;

        D\INDEX_SIZE_ERR;
        ----
        <?php

        namespace Humbug;

        use Humbug\Dom as D;
        \Dom\INDEX_SIZE_ERR;

        PHP,
];
