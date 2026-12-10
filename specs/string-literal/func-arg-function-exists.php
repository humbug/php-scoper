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
        title: 'String literal used as a function_exists() argument',
    ),

    'Namespaced, global and internal functions' => <<<'PHP'
        <?php

        function_exists('Acme\foo');
        function_exists('\\Acme\\foo');
        function_exists('Humbug\\Acme\\foo');
        function_exists('\\Humbug\\Acme\\foo');

        function_exists('dump');
        function_exists('\\dump');
        function_exists('Humbug\\dump');
        function_exists('\\Humbug\\dump');

        function_exists('var_dump');
        function_exists('\\var_dump');
        function_exists('Humbug\\var_dump');
        function_exists('\\Humbug\\var_dump');

        ----
        <?php

        namespace Humbug;

        \function_exists('Humbug\Acme\foo');
        \function_exists('Humbug\Acme\foo');
        \function_exists('Humbug\\Acme\\foo');
        \function_exists('Humbug\Acme\foo');
        \function_exists('Humbug\dump');
        \function_exists('Humbug\dump');
        \function_exists('Humbug\\dump');
        \function_exists('Humbug\dump');
        \function_exists('var_dump');
        \function_exists('\\var_dump');
        \function_exists('Humbug\\var_dump');
        \function_exists('Humbug\var_dump');

        PHP,

    'Exposed functions' => SpecWithConfig::create(
        exposeFunctions: ['Acme\foo', 'dump'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
            ['dump', 'Humbug\dump'],
        ],
        spec: <<<'PHP'
            <?php

            function_exists('Acme\foo');
            function_exists('\\Acme\\foo');
            function_exists('Humbug\\Acme\\foo');
            function_exists('\\Humbug\\Acme\\foo');

            function_exists('dump');
            function_exists('\\dump');
            function_exists('Humbug\\dump');
            function_exists('\\Humbug\\dump');

            function_exists('var_dump');
            function_exists('\\var_dump');
            function_exists('Humbug\\var_dump');
            function_exists('\\Humbug\\var_dump');

            ----
            <?php

            namespace Humbug;

            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\\Acme\\foo');
            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\dump');
            \function_exists('Humbug\dump');
            \function_exists('Humbug\\dump');
            \function_exists('Humbug\dump');
            \function_exists('var_dump');
            \function_exists('\\var_dump');
            \function_exists('Humbug\\var_dump');
            \function_exists('Humbug\var_dump');

            PHP,
    ),

    'Function of an excluded namespace with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Acme',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            function_exists('Acme\foo');
            function_exists('\\Acme\\foo');
            function_exists('Humbug\\Acme\\foo');
            function_exists('\\Humbug\\Acme\\foo');

            function_exists('dump');
            function_exists('\\dump');
            function_exists('Humbug\\dump');
            function_exists('\\Humbug\\dump');

            function_exists('var_dump');
            function_exists('\\var_dump');
            function_exists('Humbug\\var_dump');
            function_exists('\\Humbug\\var_dump');

            ----
            <?php

            namespace {
                \function_exists('Acme\foo');
                \function_exists('\\Acme\\foo');
                \function_exists('Humbug\\Acme\\foo');
                \function_exists('Humbug\Acme\foo');
                \function_exists('dump');
                \function_exists('\\dump');
                \function_exists('Humbug\\dump');
                \function_exists('Humbug\dump');
                \function_exists('var_dump');
                \function_exists('\\var_dump');
                \function_exists('Humbug\\var_dump');
                \function_exists('Humbug\var_dump');
            }

            PHP,
    ),

    'With the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['dump', 'Humbug\dump'],
        ],
        spec: <<<'PHP'
            <?php

            function_exists('Acme\foo');
            function_exists('\\Acme\\foo');
            function_exists('Humbug\\Acme\\foo');
            function_exists('\\Humbug\\Acme\\foo');

            function_exists('dump');
            function_exists('\\dump');
            function_exists('Humbug\\dump');
            function_exists('\\Humbug\\dump');

            function_exists('var_dump');
            function_exists('\\var_dump');
            function_exists('Humbug\\var_dump');
            function_exists('\\Humbug\\var_dump');

            ----
            <?php

            namespace Humbug;

            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\\Acme\\foo');
            \function_exists('Humbug\Acme\foo');
            \function_exists('Humbug\dump');
            \function_exists('Humbug\dump');
            \function_exists('Humbug\\dump');
            \function_exists('Humbug\dump');
            \function_exists('var_dump');
            \function_exists('\\var_dump');
            \function_exists('Humbug\\var_dump');
            \function_exists('Humbug\var_dump');

            PHP,
    ),

    'Namespaced, global and internal functions formed by concatenated strings' => <<<'PHP'
        <?php

        function_exists('Acme\foo'.'');
        function_exists('\\Acme\\foo'.'');
        function_exists('Humbug\\Acme\\foo'.'');
        function_exists('\\Humbug\\Acme\\foo'.'');

        function_exists('dump'.'');
        function_exists('\\dump'.'');
        function_exists('Humbug\\dump'.'');
        function_exists('\\Humbug\\dump'.'');

        function_exists('var_dump'.'');
        function_exists('\\var_dump'.'');
        function_exists('Humbug\\var_dump'.'');
        function_exists('\\Humbug\\var_dump'.'');

        ----
        <?php

        namespace Humbug;

        \function_exists('Acme\foo'.'');
        \function_exists('\\Acme\\foo'.'');
        \function_exists('Humbug\\Acme\\foo'.'');
        \function_exists('\\Humbug\\Acme\\foo'.'');
        \function_exists('dump'.'');
        \function_exists('\\dump'.'');
        \function_exists('Humbug\\dump'.'');
        \function_exists('\\Humbug\\dump'.'');
        \function_exists('var_dump'.'');
        \function_exists('\\var_dump'.'');
        \function_exists('Humbug\\var_dump'.'');
        \function_exists('\\Humbug\\var_dump'.'');

        PHP,

    'Existence check of a global function' => <<<'PHP'
        <?php

        function_exists('main');
        ----
        <?php

        namespace Humbug;

        \function_exists('Humbug\main');

        PHP,

    'Existence check of an exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['main'],
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            function_exists('main');
            ----
            <?php

            namespace Humbug;

            \function_exists('Humbug\main');

            PHP,
    ),

    'Existence check of a global function with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            function_exists('main');
            ----
            <?php

            namespace Humbug;

            \function_exists('Humbug\main');

            PHP,
    ),

    'Existence check of an exposed namespaced function in a namespace' => SpecWithConfig::create(
        exposeFunctions: ['Acme\main'],
        expectedRecordedFunctions: [
            ['Acme\main', 'Humbug\Acme\main'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function_exists('Acme\main');
            ----
            <?php

            namespace Humbug\Acme;

            function_exists('Humbug\Acme\main');

            PHP,
    ),

    'Existence check of a function of an excluded namespace in that namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function_exists('Acme\main');
            ----
            <?php

            namespace Acme;

            function_exists('Acme\main');

            PHP,
    ),
];
