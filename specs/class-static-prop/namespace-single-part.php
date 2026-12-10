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
        title: 'Static property fetch of a single-part class name in a namespace',
    ),

    'Static property fetch of a class of the current namespace' => <<<'PHP'
        <?php

        namespace X;

        class Command {}

        Command::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        class Command {}

        Command::$mainStaticProp;

        PHP,

    'FQ constant call on a class belonging to the global namespace or the current namespace' => <<<'PHP'
        <?php

        namespace {
            class Command {}
        }

        namespace X {
            \Command::$mainStaticProp;
        }
        ----
        <?php

        namespace Humbug {
            class Command {}
        }

        namespace Humbug\X {
            \Humbug\Command::$mainStaticProp;
        }

        PHP,

    'Static property fetch of a class of the current namespace with the same short name as an internal class' => <<<'PHP'
        <?php

        namespace X;

        Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        Reflector::$mainStaticProp;

        PHP,

    'FQ constant call on an internal class belonging to the global namespace' => <<<'PHP'
        <?php

        namespace X;

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug\X;

        \Reflector::$mainStaticProp;

        PHP,

    'Static property fetch of a class of the current namespace with the same short name as an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ constant call on an exposed class belonging to the global namespace' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace X;

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug\X;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),
];
