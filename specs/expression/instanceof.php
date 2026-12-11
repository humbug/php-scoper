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
        title: 'Instanceof expressions',
    ),

    'Instanceof an internal class in the global scope' => <<<'PHP'
        <?php

        $x = new stdClass();
        $x instanceof stdClass;
        ----
        <?php

        namespace Humbug;

        $x = new \stdClass();
        $x instanceof \stdClass;

        PHP,

    'Instanceof an internal class imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use stdClass;

        $x = new stdClass();
        $x instanceof stdClass;

        ----
        <?php

        namespace Humbug\Acme;

        use stdClass;

        $x = new stdClass();
        $x instanceof stdClass;

        PHP,

    'Instanceof a global class in the global scope' => <<<'PHP'
        <?php

        $x = new Foo();
        $x instanceof Foo;

        ----
        <?php

        namespace Humbug;

        $x = new Foo();
        $x instanceof Foo;

        PHP,

    'Instanceof a namespaced class in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x = new Foo();
        $x instanceof Foo;

        ----
        <?php

        namespace Humbug\Acme;

        $x = new Foo();
        $x instanceof Foo;

        PHP,

    'Instanceof in a ternary' => <<<'PHP'
        <?php

        namespace Acme;

        $file = new \stdClass();

        $file instanceof \SplFileInfo ? $file : new \SplFileInfo($file);

        ----
        <?php

        namespace Humbug\Acme;

        $file = new \stdClass();

        $file instanceof \SplFileInfo ? $file : new \SplFileInfo($file);

        PHP,

    'Instanceof special keywords' => <<<'PHP'
        <?php

        namespace Acme;

        $file instanceof static;
        $file instanceof self;
        $file instanceof parent;

        ----
        <?php

        namespace Humbug\Acme;

        $file instanceof static;
        $file instanceof self;
        $file instanceof parent;

        PHP,

    'Instanceof an exposed global class in the global scope' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            $x instanceof Foo;

            ----
            <?php

            namespace Humbug;

            $x instanceof \Humbug\Foo;

            PHP,
    ),

    'Instanceof a global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        spec: <<<'PHP'
            <?php

            $x instanceof Foo;

            ----
            <?php

            namespace {
                $x instanceof \Foo;
            }

            PHP,
    ),

    'Instanceof a FQ class of an excluded namespace in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['X'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $x instanceof \X\Foo;

            ----
            <?php

            namespace Humbug\Acme;

            $x instanceof \X\Foo;

            PHP,
    ),

    'Instanceof a variable' => <<<'PHP'
        <?php

        namespace Acme;

        $x instanceof $class;

        ----
        <?php

        namespace Humbug\Acme;

        $x instanceof $class;

        PHP,

    'Instanceof a FQ internal class in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x = new \stdClass();
        $x instanceof \stdClass;
        ----
        <?php

        namespace Humbug\Acme;

        $x = new \stdClass();
        $x instanceof \stdClass;

        PHP,

    'Instanceof a namespaced class imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Foo;

        $x instanceof Foo;

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Foo;

        $x instanceof Foo;

        PHP,

    // A class of an excluded namespace is made fully qualified, also when it is relative to the current namespace.
    // This is intended: `\Acme\Foo` is the same class as `Foo`, only more verbose.
    'Instanceof a class of an excluded namespace in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $x instanceof Foo;
            ----
            <?php

            namespace Acme;

            $x instanceof \Acme\Foo;

            PHP,
    ),
];
