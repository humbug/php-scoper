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
        title: 'New expression of a two-part class name in a namespace',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'New expression of a namespaced class relative to the current namespace' => <<<'PHP'
        <?php

        namespace X\Foo {
            class Bar {}
        }

        namespace X {
            new Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            new Foo\Bar();
        }

        PHP,

    'FQ new expression of a namespaced class' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace X\Foo {
            class Bar {}
        }

        namespace X {
            new \Foo\Bar();
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug\X\Foo {
            class Bar {}
        }

        namespace Humbug\X {
            new \Humbug\Foo\Bar();
        }

        PHP,
];
