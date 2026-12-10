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
        title: 'Excluded symbols',
    ),

    'Use statements of global symbols that are not excluded' => <<<'PHP'
        <?php

        use Foo;
        use const BAR;
        use function baz;

        ----
        <?php

        namespace Humbug;

        use Humbug\Foo;
        use const Humbug\BAR;
        use function Humbug\baz;

        PHP,

    'Use statements of global symbols that are not excluded with the global classes, functions and constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            use Foo;
            use const BAR;
            use function baz;

            ----
            <?php

            namespace Humbug;

            use Humbug\Foo;
            use const BAR;
            use function Humbug\baz;

            PHP,
    ),

    'Use statements of excluded global symbols' => SpecWithConfig::create(
        excludeClasses: ['Foo'],
        excludeFunctions: ['baz'],
        excludeConstants: ['BAR'],
        spec: <<<'PHP'
            <?php

            use Foo;
            use const BAR;
            use function baz;

            ----
            <?php

            namespace Humbug;

            use Foo;
            use const BAR;
            use function baz;

            PHP,
    ),

    'Excluded global constant fetched in a namespace' => SpecWithConfig::create(
        excludeConstants: ['WP_DEBUG'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            if (defined('WP_DEBUG')) {
                echo WP_DEBUG;
            }

            ----
            <?php

            namespace Humbug\Acme;

            if (defined('WP_DEBUG')) {
                echo WP_DEBUG;
            }

            PHP,
    ),

    'Excluded symbols matched with a regex used in a namespace' => SpecWithConfig::create(
        excludeConstants: ['/^WP_.*$/'],
        excludeClasses: ['/^WP_.*$/'],
        excludeFunctions: ['/^wp_.*$/'],
        spec: <<<'PHP'
            <?php

            namespace Plugin;

            wp_die();
            \wp_die();
            echo WP_DEBUG;
            echo \WP_DEBUG;
            new \WP_Error();
            new WP_Error();
            other();

            ----
            <?php

            namespace Humbug\Plugin;

            wp_die();
            \wp_die();
            echo WP_DEBUG;
            echo \WP_DEBUG;
            new \WP_Error();
            new WP_Error();
            other();

            PHP,
    ),

    'Declaration and usages of an excluded namespaced function and constant' => SpecWithConfig::create(
        excludeConstants: ['Acme\BAR'],
        excludeFunctions: ['Acme\foo'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function foo() {}
            const BAR = 1;

            foo();
            echo BAR;

            namespace App;

            use function Acme\foo;
            use const Acme\BAR;

            foo();
            \Acme\foo();
            echo BAR;
            echo \Acme\BAR;

            ----
            <?php

            namespace Humbug\Acme;

            function foo() {}
            \define('Acme\BAR', 1);

            foo();
            echo \Acme\BAR;

            namespace Humbug\App;

            use function Acme\foo;
            use const Acme\BAR;

            foo();
            \Acme\foo();
            echo BAR;
            echo \Acme\BAR;

            PHP,
    ),
];
