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
        title: 'Static property fetch of a single-part class name in the global scope',
    ),

    'Static property fetch of a global class' => <<<'PHP'
        <?php

        class Command {}

        Command::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        class Command {}
        Command::$mainStaticProp;

        PHP,

    // TODO: with the global namespace excluded, global classes are not prefixed, so no `class_alias()` should be appended and nothing should be recorded.
    'Static property fetch of a global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        expectedRecordedClasses: [
            ['Command', 'Humbug\Command'],
        ],
        spec: <<<'PHP'
            <?php

            class Command {}

            Command::$mainStaticProp;
            ----
            <?php

            namespace {
                class Command {}
                \class_alias('Humbug\Command', 'Command', \false);
                \Command::$mainStaticProp;
            }

            PHP,
    ),

    'FQ static property fetch of a global class' => <<<'PHP'
        <?php

        class Command {}

        \Command::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        class Command {}
        \Humbug\Command::$mainStaticProp;

        PHP,

    'Static property fetch of an internal global class' => <<<'PHP'
        <?php

        Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        \Reflector::$mainStaticProp;

        PHP,

    'FQ static property fetch of an internal global class' => <<<'PHP'
        <?php

        \Reflector::$mainStaticProp;
        ----
        <?php

        namespace Humbug;

        \Reflector::$mainStaticProp;

        PHP,

    // TODO: this should not have been made into a FQC call
    'Static property fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),

    'Static property fetch of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            Foo::$mainStaticProp;

            PHP,
    ),

    'FQ static property fetch of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            \Foo::$mainStaticProp;
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            \Humbug\Foo::$mainStaticProp;

            PHP,
    ),
];
