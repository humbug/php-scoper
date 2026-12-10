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
        title: 'Class constant fetch of a single-part class name imported with a use statement in the global scope',
    ),

    'Class constant fetch of a global class imported with a use statement' => <<<'PHP'
        <?php

        class Command {}

        use Command;

        Command::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Command {}
        use Humbug\Command;
        Command::MAIN_CONST;

        PHP,

    'FQ class constant fetch of a global class imported with a use statement' => <<<'PHP'
        <?php

        class Command {}

        use Command;

        \Command::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Command {}
        use Humbug\Command;
        \Humbug\Command::MAIN_CONST;

        PHP,

    'Class constant fetch of an internal global class imported with a use statement' => <<<'PHP'
        <?php

        use Reflector;

        Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        use Reflector;
        Reflector::MAIN_CONST;

        PHP,

    'FQ class constant fetch of an internal global class imported with a use statement' => <<<'PHP'
        <?php

        use Reflector;

        \Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        use Reflector;
        \Reflector::MAIN_CONST;

        PHP,

    'Class constant fetch of an exposed global class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo;

            Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            use Humbug\Foo;
            Foo::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of an exposed global class imported with a use statement' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            use Foo;

            \Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            use Humbug\Foo;
            \Humbug\Foo::MAIN_CONST;

            PHP,
    ),
];
