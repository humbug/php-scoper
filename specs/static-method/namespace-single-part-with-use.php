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
        title: 'Static method call of a single-part class name imported with a use statement in a namespace',
    ),

    'Static method call of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo;

            Foo::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo;

            Foo::main();
        }

        PHP,

    'FQ static method call of a global class imported with a use statement' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace A {
            use Foo;

            \Foo::main();
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\A {
            use Humbug\Foo;

            \Humbug\Foo::main();
        }

        PHP,

    'Static method call of an internal class imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use Closure;

        Closure::bind();
        ----
        <?php

        namespace Humbug\A;

        use Closure;

        Closure::bind();

        PHP,

    'FQ static method call of an internal class imported with a use statement' => <<<'PHP'
        <?php

        namespace A;

        use Closure;

        \Closure::bind();
        ----
        <?php

        namespace Humbug\A;

        use Closure;

        \Closure::bind();

        PHP,

    'Static method call of an internal class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace A;

            use Closure;

            Closure::bind();
            ----
            <?php

            namespace Humbug\A;

            use Closure;

            Closure::bind();

            PHP,
    ),

    'FQ static method call of an internal class imported with a use statement with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            namespace A;

            use Closure;

            \Closure::bind();
            ----
            <?php

            namespace Humbug\A;

            use Closure;

            \Closure::bind();

            PHP,
    ),
];
