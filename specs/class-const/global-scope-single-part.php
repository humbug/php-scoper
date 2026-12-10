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
        title: 'Class constant fetch of a single-part class name in the global scope',
    ),

    'Class constant fetch of a global class' => <<<'PHP'
        <?php

        class Command {}

        Command::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Command {}
        Command::MAIN_CONST;

        PHP,

    // TODO: with the global namespace excluded, global classes are not prefixed, so no `class_alias()` should be appended and nothing should be recorded.
    'Class constant fetch of a global class declared in the same file with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        expectedRecordedClasses: [
            ['Command', 'Humbug\Command'],
        ],
        spec: <<<'PHP'
            <?php

            class Command {}

            Command::MAIN_CONST;
            ----
            <?php

            namespace {
                class Command {}
                \class_alias('Humbug\Command', 'Command', \false);
                \Command::MAIN_CONST;
            }

            PHP,
    ),

    'FQ class constant fetch of a global class' => <<<'PHP'
        <?php

        class Command {}

        \Command::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        class Command {}
        \Humbug\Command::MAIN_CONST;

        PHP,

    'Class constant fetch of an internal global class' => <<<'PHP'
        <?php

        Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        \Reflector::MAIN_CONST;

        PHP,

    'FQ class constant fetch of an internal global class' => <<<'PHP'
        <?php

        \Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        \Reflector::MAIN_CONST;

        PHP,

    'Class constant fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            \Humbug\Foo::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            \Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            \Humbug\Foo::MAIN_CONST;

            PHP,
    ),

    'Class constant fetch of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            Foo::MAIN_CONST;

            PHP,
    ),

    'FQ class constant fetch of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            \Foo::MAIN_CONST;
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            \Humbug\Foo::MAIN_CONST;

            PHP,
    ),
];
