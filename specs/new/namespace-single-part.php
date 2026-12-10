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
        title: 'New expression of a single-part class name in a namespace',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'New expression of a class of the current namespace' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            namespace A;

            class Foo {}

            new Foo();
            ----
            <?php

            namespace Humbug\A;

            class Foo {}

            new Foo();

            PHP,
    ),

    'FQ new expression of a global class' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            namespace {
                class Foo {}
            }

            namespace A {
                new \Foo();
            }
            ----
            <?php

            namespace Humbug {
                class Foo {}
            }

            namespace Humbug\A {
                new \Humbug\Foo();
            }

            PHP,
    ),
];
