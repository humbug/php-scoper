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
        title: 'Function call of a global function in the global scope',
    ),

    'Function call of a global function' => <<<'PHP'
        <?php

        main();
        ----
        <?php

        namespace Humbug;

        main();

        PHP,

    'Uppercase function call of a global function' => <<<'PHP'
        <?php

        MAIN();
        ----
        <?php

        namespace Humbug;

        MAIN();

        PHP,

    'FQ function call of a global function' => <<<'PHP'
        <?php

        \main();
        ----
        <?php

        namespace Humbug;

        \Humbug\main();

        PHP,

    'Function call of an internal function' => <<<'PHP'
        <?php

        is_array();
        ----
        <?php

        namespace Humbug;

        \is_array();

        PHP,

    'Uppercase function call of an internal function' => <<<'PHP'
        <?php

        IS_ARRAY();
        ----
        <?php

        namespace Humbug;

        \IS_ARRAY();

        PHP,

    'FQ function call of an internal function' => <<<'PHP'
        <?php

        \is_array();
        ----
        <?php

        namespace Humbug;

        \is_array();

        PHP,

    'Uppercase FQ function call of an internal function' => <<<'PHP'
        <?php

        \IS_ARRAY();
        ----
        <?php

        namespace Humbug;

        \IS_ARRAY();

        PHP,

    'Function call of an internal function with a class use statement of the same name' => <<<'PHP'
        <?php

        use Acme\Glob;

        glob();
        ----
        <?php

        namespace Humbug;

        use Humbug\Acme\Glob;
        \glob();

        PHP,

    'Function call of an exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['main'],
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            main();
            ----
            <?php

            namespace Humbug;

            \Humbug\main();

            PHP,
    ),

    'Function call of a global function with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            main();
            ----
            <?php

            namespace Humbug;

            main();

            PHP,
    ),

    'FQ function call of an exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['main'],
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            \main();
            ----
            <?php

            namespace Humbug;

            \Humbug\main();

            PHP,
    ),

    'FQ function call of a global function with the global functions exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: true,
        expectedRecordedFunctions: [
            ['main', 'Humbug\main'],
        ],
        spec: <<<'PHP'
            <?php

            \main();
            ----
            <?php

            namespace Humbug;

            \Humbug\main();

            PHP,
    ),

    'Function call of an excluded function' => SpecWithConfig::create(
        excludeFunctions: ['foo'],
        spec: <<<'PHP'
            <?php

            foo();
            FOO();
            \foo();
            ----
            <?php

            namespace Humbug;

            \foo();
            \FOO();
            \foo();

            PHP,
    ),

    'Function call of a global function with a class use statement of the same name' => <<<'PHP'
        <?php

        use Acme\Foo;

        foo();
        ----
        <?php

        namespace Humbug;

        use Humbug\Acme\Foo;
        foo();

        PHP,
];
