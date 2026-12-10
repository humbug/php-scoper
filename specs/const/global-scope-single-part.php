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
        title: 'Constant fetch of a global constant in the global scope',
    ),

    'Constant fetch of a global constant' => <<<'PHP'
        <?php

        DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        \Humbug\DUMMY_CONST;

        PHP,

    'Constant fetch of an exposed global constant' => SpecWithConfig::create(
        exposeConstants: ['DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            DUMMY_CONST;
            ----
            <?php

            namespace Humbug;

            \DUMMY_CONST;

            PHP,
    ),

    'Constant fetch of a global constant with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [''],
        spec: <<<'PHP'
            <?php

            DUMMY_CONST;
            ----
            <?php

            namespace {
                \DUMMY_CONST;
            }

            PHP,
    ),

    'Constant fetch of an internal constant' => <<<'PHP'
        <?php

        DIRECTORY_SEPARATOR;
        ----
        <?php

        namespace Humbug;

        \DIRECTORY_SEPARATOR;

        PHP,

    'FQ constant fetch of a global constant' => <<<'PHP'
        <?php

        \DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        \Humbug\DUMMY_CONST;

        PHP,

    'Constant fetch of an internal constant with a class use statement of the same name' => <<<'PHP'
        <?php

        use Acme\Inf;

        INF;
        ----
        <?php

        namespace Humbug;

        use Humbug\Acme\Inf;
        \INF;

        PHP,

    'Constant fetch of an excluded constant' => SpecWithConfig::create(
        excludeConstants: ['FOO'],
        spec: <<<'PHP'
            <?php

            FOO;
            \FOO;
            ----
            <?php

            namespace Humbug;

            \FOO;
            \FOO;

            PHP,
    ),

    'Constant fetch of a global constant with a class use statement of the same name' => <<<'PHP'
        <?php

        use Acme\Foo;

        FOO;
        ----
        <?php

        namespace Humbug;

        use Humbug\Acme\Foo;
        \Humbug\FOO;

        PHP,
];
