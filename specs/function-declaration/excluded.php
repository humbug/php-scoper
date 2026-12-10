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
        title: 'Conditional declaration of an excluded global function in the global scope',
        excludeFunctions: ['new_php20_function'],
        expectedRecordedFunctions: [
            ['new_php20_function', 'Humbug\new_php20_function'],
        ],
    ),

    'Declaration of an excluded global function in an if statement' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with an equal comparison to false' => <<<'PHP'
        <?php

        if (false == function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\false == \function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a reversed equal comparison to false' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function') == false) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function') == \false && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with an identical comparison to false' => <<<'PHP'
        <?php

        if (false === function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\false === \function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a reversed identical comparison to false' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function') === false) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function') === \false && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement already checking the prefixed function' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && !function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement without a negation' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the left of an && condition' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && \PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the right of an && condition' => <<<'PHP'
        <?php

        if (PHP_VERSION_ID <= 80000 && !function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\PHP_VERSION_ID <= 80000 && (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function'))) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the left of an || condition' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') || PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') || \PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement nested in another if statement' => <<<'PHP'
        <?php

        if (PHP_VERSION_ID < 80000) {
            if (!function_exists('new_php20_function')) {
                function new_php20_function() {}
            }
        }
        ----
        <?php

        namespace Humbug;

        if (\PHP_VERSION_ID < 80000) {
            if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
                function new_php20_function() {}
            }
        }

        PHP,

    'Declaration of an excluded global function in an if statement also checking a global function' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && !function_exists('bar')) {
            function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && !\function_exists('Humbug\bar')) {
            function new_php20_function() {}
        }

        PHP,

    // TODO: the added check should look up `Humbug\new_php20_function`: the doubled backslash makes it look up a function that never exists.
    'Declaration of an excluded global function in an if statement with a leading backslash in the function_exists() argument' => <<<'PHP'
        <?php

        if (!function_exists('\new_php20_function')) {
            function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('\new_php20_function') && !\function_exists('Humbug\\\\new_php20_function')) {
            function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the right of an || condition' => <<<'PHP'
        <?php

        if (PHP_VERSION_ID <= 80000 || !function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\PHP_VERSION_ID <= 80000 || !\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,
];
