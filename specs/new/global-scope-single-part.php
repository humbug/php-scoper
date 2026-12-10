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
        title: 'New expression of a single-part class name in the global scope',
    ),

    'New expression of a global class' => <<<'PHP'
        <?php

        new Foo();
        ----
        <?php

        namespace Humbug;

        new Foo();

        PHP,

    'New expression of an internal class' => <<<'PHP'
        <?php

        new ArrayIterator([]);
        ----
        <?php

        namespace Humbug;

        new \ArrayIterator([]);

        PHP,

    'FQ new expression of a global class' => <<<'PHP'
        <?php

        new \Foo();
        ----
        <?php

        namespace Humbug;

        new \Humbug\Foo();

        PHP,

    'New expression of an unknown global class' => <<<'PHP'
        <?php

        new Unknown();
        ----
        <?php

        namespace Humbug;

        new Unknown();

        PHP,

    'FQ new expression of an internal class' => <<<'PHP'
        <?php

        new \ArrayIterator();
        ----
        <?php

        namespace Humbug;

        new \ArrayIterator();

        PHP,

    'New expression of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            new Foo();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            new \Humbug\Foo();

            PHP,
    ),

    'FQ new expression of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            new \Foo();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            new \Humbug\Foo();

            PHP,
    ),

    'New expression of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            new Foo();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            new Foo();

            PHP,
    ),

    'FQ new expression of a global class with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        expectedRecordedClasses: [
            ['Foo', 'Humbug\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            class Foo {}

            new \Foo();
            ----
            <?php

            namespace Humbug;

            class Foo {}
            \class_alias('Humbug\Foo', 'Foo', \false);
            new \Humbug\Foo();

            PHP,
    ),
];
