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

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement already checking the prefixed function with a different case' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && !function_exists('Humbug\New_Php20_Function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\New_Php20_Function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement also calling is_callable() on the prefixed function' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && !is_callable('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && !\is_callable('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with an identical comparison to an uppercase false' => <<<'PHP'
        <?php

        if (FALSE === function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\FALSE === \function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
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

    'Declaration of an excluded global function in an if statement with a leading backslash in the function_exists() argument' => <<<'PHP'
        <?php

        if (!function_exists('\new_php20_function')) {
            function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('\new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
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

    'Declaration of two excluded global functions in an if statement checking both' => SpecWithConfig::create(
        excludeFunctions: ['new_php20_function', 'other_php20_function'],
        expectedRecordedFunctions: [
            ['new_php20_function', 'Humbug\new_php20_function'],
            ['other_php20_function', 'Humbug\other_php20_function'],
        ],
        spec: <<<'PHP'
            <?php

            if (!function_exists('new_php20_function') && !function_exists('other_php20_function')) {
               function new_php20_function() {}
               function other_php20_function() {}
            }
            ----
            <?php

            namespace Humbug;

            if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && (!\function_exists('other_php20_function') && !\function_exists('Humbug\other_php20_function'))) {
               function new_php20_function() {}
               function other_php20_function() {}
            }

            PHP,
    ),

    'Declaration of an excluded global function in an if statement on the left of a chain of && conditions' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') && PHP_VERSION_ID <= 80000 && PHP_OS_FAMILY === 'Linux') {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') && \PHP_VERSION_ID <= 80000 && \PHP_OS_FAMILY === 'Linux') {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the left of an and condition' => <<<'PHP'
        <?php

        if (!function_exists('new_php20_function') and PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function') and \PHP_VERSION_ID <= 80000) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement on the right of an or condition' => <<<'PHP'
        <?php

        if (PHP_VERSION_ID <= 80000 or !function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\PHP_VERSION_ID <= 80000 or !\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an elseif statement' => <<<'PHP'
        <?php

        if (PHP_VERSION_ID > 90000) {
        } elseif (!function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\PHP_VERSION_ID > 90000) {
        } elseif (!\function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a not identical comparison to true' => <<<'PHP'
        <?php

        if (true !== function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\true !== \function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a reversed not equal comparison to true' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function') != true) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function') != \true && !\function_exists('Humbug\new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with an identical comparison to true' => <<<'PHP'
        <?php

        if (true === function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\true === \function_exists('new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a reversed equal comparison to true' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function') == true) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function') == \true) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a not identical comparison to false' => <<<'PHP'
        <?php

        if (false !== function_exists('new_php20_function')) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\false !== \function_exists('new_php20_function')) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a negated && condition' => <<<'PHP'
        <?php

        if (!(function_exists('new_php20_function') && PHP_VERSION_ID <= 80000)) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (!(\function_exists('new_php20_function') && \PHP_VERSION_ID <= 80000)) {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function after an if statement returning early if it exists' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function')) {
            return;
        }

        function new_php20_function() {}
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function')) {
            return;
        }
        function new_php20_function() {}

        PHP,

    'Declaration of an excluded global function in the else branch of an if statement checking it exists' => <<<'PHP'
        <?php

        if (function_exists('new_php20_function')) {
        } else {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        if (\function_exists('new_php20_function')) {
        } else {
           function new_php20_function() {}
        }

        PHP,

    'Declaration of an excluded global function in an if statement with a variable as the function_exists() argument' => <<<'PHP'
        <?php

        $function = 'new_php20_function';

        if (!function_exists($function)) {
           function new_php20_function() {}
        }
        ----
        <?php

        namespace Humbug;

        $function = 'new_php20_function';
        if (!\function_exists($function)) {
           function new_php20_function() {}
        }

        PHP,
];
