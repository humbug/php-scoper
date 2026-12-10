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
        title: 'Constant fetch of internal constants and of constants named like them',
        exposeGlobalFunctions: true,
    ),

    'Constant fetch and declaration with define() of internal constants in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x = DIRECTORY_SEPARATOR;

        if (!defined('PATH_SEPARATOR')) {
            define('PATH_SEPARATOR', "\n");
        }

        ----
        <?php

        namespace Humbug\Acme;

        $x = DIRECTORY_SEPARATOR;

        if (!defined('PATH_SEPARATOR')) {
            define('PATH_SEPARATOR', "\n");
        }

        PHP,

    'Constant fetch of a namespaced constant named like an internal constant imported with a use statement and declaration with define() of an internal constant' => <<<'PHP'
        <?php

        namespace Acme;

        use const Acme\DIRECTORY_SEPARATOR;

        $x = DIRECTORY_SEPARATOR;

        if (!defined('PATH_SEPARATOR')) {
            define('PATH_SEPARATOR', "\n");
        }

        ----
        <?php

        namespace Humbug\Acme;

        use const Humbug\Acme\DIRECTORY_SEPARATOR;

        $x = DIRECTORY_SEPARATOR;

        if (!defined('PATH_SEPARATOR')) {
            define('PATH_SEPARATOR', "\n");
        }

        PHP,

    'Constant fetch of internal constants in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        if (true !== false && defined('PHP_VERSION')) {
            trigger_error(PHP_VERSION, E_USER_WARNING);
        }

        ----
        <?php

        namespace Humbug\Acme;

        if (true !== false && defined('PHP_VERSION')) {
            trigger_error(PHP_VERSION, E_USER_WARNING);
        }

        PHP,

    'Constant fetch of internal constants in the global scope' => <<<'PHP'
        <?php

        if (true !== false && defined('PHP_VERSION')) {
            trigger_error(PHP_VERSION, E_USER_WARNING);
        }

        ----
        <?php

        namespace Humbug;

        if (\true !== \false && \defined('PHP_VERSION')) {
            \trigger_error(\PHP_VERSION, \E_USER_WARNING);
        }

        PHP,

    // An unqualified constant in a namespace refers to the namespaced constant
    // when it exists, and otherwise falls back to the global one. Leaving it
    // unqualified preserves this: making it fully qualified would make it
    // refer to the internal constant instead.
    'Constant fetch of a namespaced constant named like an internal constant' => <<<'PHP'
        <?php

        namespace Acme;

        const E_ALL = 1;

        echo E_ALL;
        echo \E_ALL;

        ----
        <?php

        namespace Humbug\Acme;

        const E_ALL = 1;

        echo E_ALL;
        echo \E_ALL;

        PHP,

    'Constant fetch of an internal constant in an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            echo PHP_EOL;
            echo \PHP_EOL;

            ----
            <?php

            namespace Acme;

            echo PHP_EOL;
            echo \PHP_EOL;

            PHP,
    ),

    // Exposed constants are made fully qualified, but internal constants are
    // left unqualified, even when they are also listed as exposed.
    'Constant fetch of internal and exposed constants in a namespace' => SpecWithConfig::create(
        exposeConstants: ['FOO', 'PHP_EOL'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            echo FOO, PHP_EOL;

            ----
            <?php

            namespace Humbug\Acme;

            echo \FOO, PHP_EOL;

            PHP,
    ),

    'Constant fetch of an internal constant imported with a use statement' => <<<'PHP'
        <?php

        namespace Acme;

        use const PHP_EOL;

        echo PHP_EOL;
        ----
        <?php

        namespace Humbug\Acme;

        use const PHP_EOL;

        echo PHP_EOL;

        PHP,

    'Constant fetch of an internal constant imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace Acme;

        use const PHP_EOL as EOL;

        echo EOL;
        ----
        <?php

        namespace Humbug\Acme;

        use const PHP_EOL as EOL;

        echo EOL;

        PHP,
];
