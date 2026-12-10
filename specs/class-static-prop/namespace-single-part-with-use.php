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
        title: 'Static property fetch of a single-part class name imported with a use statement in a namespace',
    ),

    'Constant call on a class which is imported via a use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace {
            class Foo {}
        }

        namespace X {
            use Foo;

            Foo::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Foo {}
        }

        namespace Humbug\X {
            use Humbug\Foo;

            Foo::$mainStaticProp;
        }

        PHP,

    'FQ constant call on a class which is imported via a use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace {
            class Command {}
        }

        namespace X {
            use Command;

            \Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Command {}
        }

        namespace Humbug\X {
            use Humbug\Command;

            \Humbug\Command::$mainStaticProp;
        }

        PHP,

    'Constant call on an internal class which is imported via a use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace X;

        use Reflector;

        Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        use Reflector;

        Reflector::$mainStaticProp;

        PHP,

    'FQ constant call on an internal class which is imported via a use statement and which belongs to the global namespace' => <<<'PHP'
        <?php

        namespace X;

        use Reflector;

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        use Reflector;

        \Reflector::$mainStaticProp;

        PHP,

    'Constant call on an exposed class which is imported via a use statement and which belongs to the global namespace' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Foo;

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Foo;

            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ constant call on an exposed class which is imported via a use statement and which belongs to the global namespace' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Foo;

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Foo;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),
];
