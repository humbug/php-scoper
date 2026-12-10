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

return [
    'meta' => new Meta(
        title: 'Intersection types',
    ),

    'Method parameter and return types' => <<<'PHP'
        <?php

        class X
        {
            public function method1(Y&Z $a, Y $b): Y&Z
            {
            }
        }

        ----
        <?php

        namespace Humbug;

        class X
        {
            public function method1(Y&Z $a, Y $b): Y&Z
            {
            }
        }

        PHP,

    'Function parameter and return types' => <<<'PHP'
        <?php

        function fun1(Y&Z $a): Y&Z
        {
        }

        ----
        <?php

        namespace Humbug;

        function fun1(Y&Z $a): Y&Z
        {
        }

        PHP,

    'Property types' => <<<'PHP'
        <?php

        class X
        {
            private Y&Z $x;
        }

        ----
        <?php

        namespace Humbug;

        class X
        {
            private Y&Z $x;
        }

        PHP,

    'Trait property, parameter and return types' => <<<'PHP'
        <?php

        trait X
        {
            private Y&Z $x;
            public function method1(Y&Z $a): Y&Z
            {
            }
        }

        ----
        <?php

        namespace Humbug;

        trait X
        {
            private Y&Z $x;
            public function method1(Y&Z $a): Y&Z
            {
            }
        }

        PHP,

    'Interface method parameter and return types' => <<<'PHP'
        <?php

        interface X
        {
            public function method1(Y&Z $a): Y&Z;
        }

        ----
        <?php

        namespace Humbug;

        interface X
        {
            public function method1(Y&Z $a): Y&Z;
        }

        PHP,
];
