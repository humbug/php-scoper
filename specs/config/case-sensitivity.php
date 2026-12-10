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
];
