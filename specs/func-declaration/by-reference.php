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
        title: 'Signature recorded for the alias of an exposed function with by-reference parameters',
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['foo', 'Humbug\foo'],
        ],
    ),

    'No by-reference parameter' => <<<'PHP'
        <?php

        function foo($a, $b = 1) {}

        ----
        <?php

        namespace Humbug;

        function foo($a, $b = 1)
        {
        }

        PHP,

    'By-reference parameter' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo(&$counter)',
        ],
        spec: <<<'PHP'
            <?php

            function foo(int &$counter, int $step = 1): void {}

            ----
            <?php

            namespace Humbug;

            function foo(int &$counter, int $step = 1): void
            {
            }

            PHP,
    ),

    'Parameters up to the last by-reference one' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo($a, &$b, $c, &$d)',
        ],
        spec: <<<'PHP'
            <?php

            function foo($a, &$b, $c, &$d, $e) {}

            ----
            <?php

            namespace Humbug;

            function foo($a, &$b, $c, &$d, $e)
            {
            }

            PHP,
    ),

    'Literal default values' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            "function foo(\$a = 10, \$b = -1.5, \$c = +2, \$d = 'x', \$e = [1, 'k' => true], \$f = null, &\$g = null)",
        ],
        spec: <<<'PHP'
            <?php

            function foo($a = 10, $b = -1.5, $c = +2, $d = 'x', $e = [1, 'k' => TRUE], $f = Null, &$g = null) {}

            ----
            <?php

            namespace Humbug;

            function foo($a = 10, $b = -1.5, $c = +2, $d = 'x', $e = [1, 'k' => \TRUE], $f = Null, &$g = null)
            {
            }

            PHP,
    ),

    'Internal constant default values in a namespace' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        expectedRecordedFunctionSignatures: [
            'function Acme\foo($a = \PHP_EOL, $b = \E_ALL, &$c = null)',
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo($a = PHP_EOL, $b = \E_ALL, &$c = null) {}

            ----
            <?php

            namespace Humbug\Acme;

            function foo($a = PHP_EOL, $b = \E_ALL, &$c = null)
            {
            }

            PHP,
    ),

    'User constant default value' => <<<'PHP'
        <?php

        function foo($a = FOO, &$b = null) {}

        ----
        <?php

        namespace Humbug;

        function foo($a = \Humbug\FOO, &$b = null)
        {
        }

        PHP,

    'Class constant default value' => <<<'PHP'
        <?php

        function foo($a = Bar::BAZ, &$b = null) {}

        ----
        <?php

        namespace Humbug;

        function foo($a = Bar::BAZ, &$b = null)
        {
        }

        PHP,

    'Magic constant default value' => <<<'PHP'
        <?php

        function foo($a = __DIR__, &$b = null) {}

        ----
        <?php

        namespace Humbug;

        function foo($a = __DIR__, &$b = null)
        {
        }

        PHP,

    'Array default value that unpacks another array' => <<<'PHP'
        <?php

        function foo($a = [...[1, 2]], &$b = null) {}

        ----
        <?php

        namespace Humbug;

        function foo($a = [...[1, 2]], &$b = null)
        {
        }

        PHP,

    'Relative constant default value' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo($a = namespace\PHP_EOL, &$b = null) {}

            ----
            <?php

            namespace Humbug\Acme;

            function foo($a = namespace\PHP_EOL, &$b = null)
            {
            }

            PHP,
    ),

    'Default value that cannot be copied after the last by-reference parameter' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo(&$a)',
        ],
        spec: <<<'PHP'
            <?php

            function foo(&$a, $b = FOO) {}

            ----
            <?php

            namespace Humbug;

            function foo(&$a, $b = \Humbug\FOO)
            {
            }

            PHP,
    ),

    'Optional parameter before a required one' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo($a, &$b)',
        ],
        spec: <<<'PHP'
            <?php

            function foo($a = 1, &$b) {}

            ----
            <?php

            namespace Humbug;

            function foo($a = 1, &$b)
            {
            }

            PHP,
    ),

    'By-reference variadic parameter' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo($a, &...$b)',
        ],
        spec: <<<'PHP'
            <?php

            function foo($a, &...$b) {}

            ----
            <?php

            namespace Humbug;

            function foo($a, &...$b)
            {
            }

            PHP,
    ),

    'Returns by reference' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function &foo()',
        ],
        spec: <<<'PHP'
            <?php

            function &foo($a) {}

            ----
            <?php

            namespace Humbug;

            function &foo($a)
            {
            }

            PHP,
    ),

    'Returns by reference with a default value that cannot be copied' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function &foo()',
        ],
        spec: <<<'PHP'
            <?php

            function &foo($a = FOO, &$b = null) {}

            ----
            <?php

            namespace Humbug;

            function &foo($a = \Humbug\FOO, &$b = null)
            {
            }

            PHP,
    ),

    'Declarations that give the same signature' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo(&$a)',
        ],
        spec: <<<'PHP'
            <?php

            if (PHP_VERSION_ID >= 80000) {
                function foo(&$a, $b) {}
            } else {
                function foo(&$a) {}
            }

            ----
            <?php

            namespace Humbug;

            if (\PHP_VERSION_ID >= 80000) {
                function foo(&$a, $b)
                {
                }
            } else {
                function foo(&$a)
                {
                }
            }

            PHP,
    ),

    'Declarations that give different signatures' => SpecWithConfig::create(
        expectedRecordedFunctionSignatures: [
            'function foo()',
        ],
        spec: <<<'PHP'
            <?php

            if (PHP_VERSION_ID >= 80000) {
                function foo(&$a) {}
            } else {
                function foo($a, &$b) {}
            }

            ----
            <?php

            namespace Humbug;

            if (\PHP_VERSION_ID >= 80000) {
                function foo(&$a)
                {
                }
            } else {
                function foo($a, &$b)
                {
                }
            }

            PHP,
    ),

    'Function called but not declared' => <<<'PHP'
        <?php

        namespace Acme;

        \foo($a);

        ----
        <?php

        namespace Humbug\Acme;

        \Humbug\foo($a);

        PHP,
];
