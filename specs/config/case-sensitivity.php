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
        title: 'Case sensitivity of excluded and exposed symbols and of names imported with a use statement',
    ),

    'Exposed class matched case-insensitively' => SpecWithConfig::create(
        exposeClasses: ['acme\foo'],
        expectedRecordedClasses: [
            ['Acme\Foo', 'Humbug\Acme\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Foo {
                public function foo() {}
            }
            ----
            <?php

            namespace Humbug\Acme;

            class Foo {
                public function foo() {}
            }
            \class_alias('Humbug\Acme\Foo', 'Acme\Foo', \false);

            PHP,
    ),

    'Exposed constant matched case-sensitively' => SpecWithConfig::create(
        exposeConstants: ['Acme\Foo', 'Acme\Bar'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO = 'foo';
            define('Acme\BAR', 'bar');
            echo \Acme\BAR;
            ----
            <?php

            namespace Humbug\Acme;

            const FOO = 'foo';
            define('Humbug\Acme\BAR', 'bar');
            echo \Humbug\Acme\BAR;

            PHP,
    ),

    'Namespace part of an exposed constant matched case-insensitively' => SpecWithConfig::create(
        exposeConstants: ['acme\FOO', 'acme\BAR'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO = 'foo';
            define('Acme\BAR', 'bar');
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\FOO', 'foo');
            define('Acme\BAR', 'bar');

            PHP,
    ),

    'Excluded namespace matched case-insensitively' => SpecWithConfig::create(
        excludeNamespaces: ['acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Foo {
                public function foo() {}
            }

            const FOO = 'foo';
            define('Acme\BAR', 'bar');

            namespace Bar;

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;

            new Foo();
            new \acmE\Foo();

            FOO;
            \acmE\FOO;

            BAR;
            \acmE\BAR;
            ----
            <?php

            namespace Acme;

            class Foo {
                public function foo() {}
            }

            const FOO = 'foo';
            define('Acme\BAR', 'bar');

            namespace Humbug\Bar;

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;

            new Foo();
            new \acmE\Foo();

            FOO;
            \acmE\FOO;

            BAR;
            \acmE\BAR;

            PHP,
    ),

    'Use statements of an excluded namespace matched case-insensitively in the global scope' => SpecWithConfig::create(
        excludeNamespaces: ['acme'],
        spec: <<<'PHP'
            <?php

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;
            ----
            <?php

            namespace Humbug;

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;

            PHP,
    ),

    'Exposed function matched case-insensitively' => SpecWithConfig::create(
        exposeFunctions: ['acme\FOO'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo() {}

            ----
            <?php

            namespace Humbug\Acme;

            function foo() {}

            PHP,
    ),

    'Exposed namespace matched case-insensitively' => SpecWithConfig::create(
        exposeNamespaces: ['acme'],
        expectedRecordedClasses: [
            ['Acme\Foo', 'Humbug\Acme\Foo'],
        ],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Foo {}
            function foo() {}
            const FOO = 1;

            ----
            <?php

            namespace Humbug\Acme;

            class Foo {}
            \class_alias('Humbug\Acme\Foo', 'Acme\Foo', \false);
            function foo() {}
            \define('Acme\FOO', 1);

            PHP,
    ),

    'Excluded symbols matched case-insensitively except for the constant short names' => SpecWithConfig::create(
        excludeConstants: ['acme\BAZ', 'Acme\qux'],
        excludeClasses: ['acme\foo'],
        excludeFunctions: ['ACME\BAR'],
        spec: <<<'PHP'
            <?php

            namespace App;

            new \Acme\Foo();
            \Acme\bar();
            echo \Acme\BAZ;
            echo \ACME\BAZ;
            echo \Acme\QUX;

            ----
            <?php

            namespace Humbug\App;

            new \Acme\Foo();
            \Acme\bar();
            echo \Acme\BAZ;
            echo \ACME\BAZ;
            echo \Humbug\Acme\QUX;

            PHP,
    ),

    'Class excluded or exposed with a regex matched case-insensitively' => SpecWithConfig::create(
        exposeClasses: ['/^acme\\\bar$/'],
        excludeClasses: ['/^acme\\\foo$/'],
        expectedRecordedClasses: [
            ['Acme\Bar', 'Humbug\Acme\Bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Bar {}

            new \Acme\Foo();

            ----
            <?php

            namespace Humbug\Acme;

            class Bar {}
            \class_alias('Humbug\Acme\Bar', 'Acme\Bar', \false);

            new \Acme\Foo();

            PHP,
    ),

    // TODO: `\Acme\foo` should be prefixed: constant names are case-sensitive, and the plain name `'Acme\FOO'` does not match it either.
    'Excluded constant matched case-insensitively by a regex' => SpecWithConfig::create(
        excludeConstants: ['/^Acme\\\FOO$/'],
        spec: <<<'PHP'
            <?php

            \Acme\FOO;
            \Acme\foo;
            ----
            <?php

            namespace Humbug;

            \Acme\FOO;
            \Acme\foo;

            PHP,
    ),

    'Use statements of an excluded namespace matched case-insensitively in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;
            ----
            <?php

            namespace Humbug\X;

            use Acme\Foo;
            use const Acme\FOO;
            use const Acme\BAR;

            PHP,
    ),

    'Classes imported with a use statement and used with a different case in a namespace' => <<<'PHP'
        <?php

        namespace Foo {
            class X {}
            class StdClasS {}
        }

        namespace Bar {
            use FOO\x as Y;
            use Foo\stdClass;

            var_dump(new y());
            var_dump(new STDCLASS());
        }
        ----
        <?php

        namespace Humbug\Foo {
            class X {}
            class StdClasS {}
        }

        namespace Humbug\Bar {
            use Humbug\FOO\x as Y;
            use Humbug\Foo\stdClass;

            var_dump(new y());
            var_dump(new STDCLASS());
        }

        PHP,
];
