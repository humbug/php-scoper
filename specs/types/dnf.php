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
        title: 'Disjoint Normal Form (DNF) types',
    ),

    'Property types' => <<<'PHP'
        <?php

        class X
        {
            public (A&B)|(X&Y) $prop1;
            public (\U\A&\U\B)|(\U\X&\U\Y) $prop2;
        }

        ----
        <?php

        namespace Humbug;

        class X
        {
            public (A&B)|(X&Y) $prop1;
            public (\Humbug\U\A&\Humbug\U\B)|(\Humbug\U\X&\Humbug\U\Y) $prop2;
        }

        PHP,

    'Function parameter and return types' => <<<'PHP'
        <?php

        function test((A&B)|(X&Y) $a): (A&B)|(X&Y) {}
        function test((\U\A&\U\B)|(\U\X&\U\Y) $a): (\U\A&\U\B)|(\U\X&\U\Y) {}

        ----
        <?php

        namespace Humbug;

        function test((A&B)|(X&Y) $a): (A&B)|(X&Y) {}
        function test((\Humbug\U\A&\Humbug\U\B)|(\Humbug\U\X&\Humbug\U\Y) $a): (\Humbug\U\A&\Humbug\U\B)|(\Humbug\U\X&\Humbug\U\Y) {}

        PHP,

    'DNF types of internal classes in the global scope' => <<<'PHP'
        <?php

        function f((Countable&Traversable)|null $a): (Countable&Traversable)|Iterator {}
        ----
        <?php

        namespace Humbug;

        function f((\Countable&\Traversable)|null $a): (\Countable&\Traversable)|\Iterator {}

        PHP,

    'DNF types of exposed and excluded classes in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Lib\Exposed'],
        excludeClasses: ['Lib\Excluded'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Lib\Exposed;

            function f((Exposed&\Countable)|\Lib\Excluded $a): (\Lib\Exposed&\Countable)|null {}
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\Lib\Exposed;

            function f((Exposed&\Countable)|\Lib\Excluded $a): (\Humbug\Lib\Exposed&\Countable)|null {}

            PHP,
    ),

    'DNF types of an exposed global class in the global scope' => SpecWithConfig::create(
        exposeClasses: ['Foo'],
        spec: <<<'PHP'
            <?php

            function f((Foo&Bar)|null $a): (Foo&Bar)|null {}
            ----
            <?php

            namespace Humbug;

            function f((\Humbug\Foo&Bar)|null $a): (\Humbug\Foo&Bar)|null {}

            PHP,
    ),
];
