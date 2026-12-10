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
        title: 'Static method call of a single-part class name in the global scope',
    ),

    'Static method call of a global class' => <<<'PHP'
        <?php

        class Command {}

        Command::main();
        ----
        <?php

        namespace Humbug;

        class Command {}
        Command::main();

        PHP,

    'FQ static method call of a global class' => <<<'PHP'
        <?php

        class Command {}

        \Command::main();
        ----
        <?php

        namespace Humbug;

        class Command {}
        \Humbug\Command::main();

        PHP,

    'Static method call of an internal class' => <<<'PHP'
        <?php

        Closure::bind();
        ----
        <?php

        namespace Humbug;

        \Closure::bind();

        PHP,

    'FQ static method call of an internal class' => <<<'PHP'
        <?php

        \Closure::bind();
        ----
        <?php

        namespace Humbug;

        \Closure::bind();

        PHP,

    'Static method call of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            Foo::main();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            \Humbug\Foo::main();

            PHP,
    ),

    'FQ static method call of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            \Foo::main();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            \Humbug\Foo::main();

            PHP,
    ),

    'Static method call of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            Foo::main();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            Foo::main();

            PHP,
    ),

    'FQ static method call of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            \Foo::main();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            \Humbug\Foo::main();

            PHP,
    ),

    'Static method call of a global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        spec: <<<'PHP'
            <?php

            Foo::main();
            ----
            <?php

            namespace {
                \Foo::main();
            }

            PHP,
    ),
];
