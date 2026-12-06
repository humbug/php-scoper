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
        title: 'Conditional class declaration',
    ),

    'Declaration in the global namespace' => <<<'PHP'
        <?php

        if (true) {
            class A {}
        }
        ----
        <?php

        namespace Humbug;

        if (\true) {
            class A
            {
            }
        }

        PHP,

    'Declaration of an exposed class in the global namespace' => SpecWithConfig::create(
        exposeClasses: ['A'],
        expectedRecordedClasses: [
            ['A', 'Humbug\A'],
        ],
        spec: <<<'PHP'
            <?php

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug;

            if (\true) {
                class A
                {
                }
                \class_alias('Humbug\A', 'A', \false);
            }

            PHP,
    ),

    'Declaration in a namespace' => <<<'PHP'
        <?php

        namespace Foo;

        if (true) {
            class A {}
        }
        ----
        <?php

        namespace Humbug\Foo;

        if (true) {
            class A
            {
            }
        }

        PHP,

    'Declaration of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            if (true) {
                class A
                {
                }
                \class_alias('Humbug\Foo\A', 'Foo\A', \false);
            }

            PHP,
    ),

    'Declaration of an internal class in a namespace' => SpecWithConfig::create(
        expectedRecordedClasses: [
            ['Pdo\Mysql', 'Humbug\Pdo\Mysql'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Pdo;

            if (\PHP_VERSION_ID < 80400) {
                class Mysql extends \PDO {}
            }
            ----
            <?php

            namespace Humbug\Pdo;

            if (\PHP_VERSION_ID < 80400) {
                class Mysql extends \PDO
                {
                }
                \class_alias('Humbug\Pdo\Mysql', 'Pdo\Mysql', \false);
            }

            PHP,
    ),

    'Declaration of an excluded class in a namespace' => SpecWithConfig::create(
        excludeClasses: ['Foo\A'],
        expectedRecordedClasses: [
            ['Foo\A', 'Humbug\Foo\A'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Humbug\Foo;

            if (true) {
                class A
                {
                }
                \class_alias('Humbug\Foo\A', 'Foo\A', \false);
            }

            PHP,
    ),

    'Declaration of a class in an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Foo'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            if (true) {
                class A {}
            }
            ----
            <?php

            namespace Foo;

            if (true) {
                class A
                {
                }
            }

            PHP,
    ),

    'Multiple declarations in different namespaces' => <<<'PHP'
        <?php

        namespace X {
            if (true) {
                class A {}
            }
        }

        namespace Y {
            if (true) {
                class B {}
            }
        }

        namespace Z {
            if (true) {
                class C {}
            }
        }
        ----
        <?php

        namespace Humbug\X;

        if (true) {
            class A
            {
            }
        }
        namespace Humbug\Y;

        if (true) {
            class B
            {
            }
        }
        namespace Humbug\Z;

        if (true) {
            class C
            {
            }
        }

        PHP,
];
