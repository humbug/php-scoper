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
        title: 'Class constant fetch of a single-part class name imported with an aliased use statement in the global scope',
    ),

    'Class constant fetch of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as X;

        X::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as X;
        X::MAIN_CONST;

        PHP,

    'FQ class constant fetch of a global class with the same name as the alias of an imported class' => <<<'PHP'
        <?php

        class Foo {}
        class X {}

        use Foo as X;

        \X::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        class X {}
        use Humbug\Foo as X;
        \Humbug\X::MAIN_CONST;

        PHP,

    'Class constant fetch of an internal global class imported with an aliased use statement' => <<<'PHP'
        <?php

        use Reflector as X;

        X::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        use Reflector as X;
        X::MAIN_CONST;

        PHP,

    'FQ class constant fetch of a global class with the same name as the alias of an imported internal class' => <<<'PHP'
        <?php

        class X {}

        use Reflector as X;

        \X::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class X {}
        use Reflector as X;
        \Humbug\X::MAIN_CONST;

        PHP,

    'Class constant fetch of an exposed global class imported with an aliased use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo as X;

            X::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            use Humbug\Foo as X;
            X::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of a global class with the same name as the alias of an imported exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            class X {}

            use Foo as X;

            \X::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            class X {}
            use Humbug\Foo as X;
            \Humbug\X::MAIN_CONST;

            PHP,
    ),

    'Class constant fetch of a namespaced class imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Foo {
            class Bar {}
        }

        namespace {
            use Foo\Bar as X;

            X::MAIN_CONST;
        }
        ----
        <?php

        namespace Humbug\Foo {
            class Bar {}
        }

        namespace Humbug {
            use Humbug\Foo\Bar as X;

            X::MAIN_CONST;
        }

        PHP,

    'FQ class constant fetch of a global class imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as X;

        \Foo::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as X;
        \Humbug\Foo::MAIN_CONST;

        PHP,

    'FQ class constant fetch of an internal class imported with an aliased use statement' => <<<'PHP'
        <?php

        use Reflector as X;

        \Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        use Reflector as X;
        \Reflector::MAIN_CONST;

        PHP,

    'FQ class constant fetch of an excluded class imported with an aliased use statement' => SpecWithConfig::create(
        excludeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo as X;

            \Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            use Foo as X;
            \Foo::MAIN_CONST;

            PHP,
    ),
];
