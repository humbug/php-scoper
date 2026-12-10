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
        title: 'Constant declaration with the global constants exposed',
        exposeGlobalConstants: true,
    ),

    'Declaration of constants in the global scope' => <<<'PHP'
        <?php

        const FOO_CONST = foo();
        define('BAR_CONST', foo());
        define('Acme\BAR_CONST', foo());
        define(FOO_CONST, foo());
        define(\FOO_CONST, foo());
        define(\Acme\BAR_CONST, foo());
        ----
        <?php

        namespace Humbug;

        \define('FOO_CONST', foo());
        \define('BAR_CONST', foo());
        \define('Humbug\Acme\BAR_CONST', foo());
        \define(\FOO_CONST, foo());
        \define(\FOO_CONST, foo());
        \define(\Humbug\Acme\BAR_CONST, foo());

        PHP,

    'Declaration of constants in the global scope with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [''],
        spec: <<<'PHP'
            <?php

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace {
                const FOO_CONST = \foo();
                \define('BAR_CONST', \foo());
                \define('Acme\BAR_CONST', \foo());
                \define(\FOO_CONST, \foo());
                \define(\FOO_CONST, \foo());
                \define(\Acme\BAR_CONST, \foo());
            }

            PHP,
    ),

    'Declaration of exposed constants in the global scope' => SpecWithConfig::create(
        exposeConstants: [
            'FOO_CONST',
            'BAR_CONST',
            'Acme\BAR_CONST',
        ],
        spec: <<<'PHP'
            <?php

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace Humbug;

            \define('FOO_CONST', foo());
            \define('BAR_CONST', foo());
            \define('Acme\BAR_CONST', foo());
            \define(\FOO_CONST, foo());
            \define(\FOO_CONST, foo());
            \define(\Acme\BAR_CONST, foo());

            PHP,
    ),

    'Declaration of excluded constants in the global scope' => SpecWithConfig::create(
        excludeConstants: [
            'FOO_CONST',
            'BAR_CONST',
            'Acme\BAR_CONST',
        ],
        spec: <<<'PHP'
            <?php

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace Humbug;

            \define('FOO_CONST', foo());
            \define('BAR_CONST', foo());
            \define('Acme\BAR_CONST', foo());
            \define(\FOO_CONST, foo());
            \define(\FOO_CONST, foo());
            \define(\Acme\BAR_CONST, foo());

            PHP,
    ),

    'Constants declaration in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        const FOO_CONST = foo();
        define('BAR_CONST', foo());
        define('Acme\BAR_CONST', foo());
        define(FOO_CONST, foo());
        define(\FOO_CONST, foo());
        define(\Acme\FOO_CONST, foo());
        ----
        <?php

        namespace Humbug\Acme;

        const FOO_CONST = foo();
        define('BAR_CONST', foo());
        define('Humbug\Acme\BAR_CONST', foo());
        define(FOO_CONST, foo());
        define(\FOO_CONST, foo());
        define(\Humbug\Acme\FOO_CONST, foo());

        PHP,

    'Declaration of constants in an excluded namespace with the global constants exposed' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());

            PHP,
    ),

    'Exposed constants declaration in a namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\BAR_CONST'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace Humbug\Acme;

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());

            PHP,
    ),

    'Declaration of constants of an exposed namespace with the global constants exposed' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\FOO_CONST', foo());
            define('BAR_CONST', foo());
            define('Acme\BAR_CONST', foo());
            define(FOO_CONST, foo());
            define(\FOO_CONST, foo());
            define(\Acme\BAR_CONST, foo());

            PHP,
    ),
];
