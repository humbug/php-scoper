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
        title: 'Aliased use statements of constants',
    ),

    'Aliased use statement of a global constant' => <<<'PHP'
        <?php

        use const FOO as A;

        ----
        <?php

        namespace Humbug;

        use const Humbug\FOO as A;

        PHP,

    'Aliased use statement of a global constant with the global constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        spec: <<<'PHP'
            <?php

            use const FOO as A;

            ----
            <?php

            namespace Humbug;

            use const FOO as A;

            PHP,
    ),

    'Aliased use statement of an already prefixed global constant' => <<<'PHP'
        <?php

        use const Humbug\FOO as A;

        ----
        <?php

        namespace Humbug;

        use const Humbug\FOO as A;

        PHP,

    'Aliased use statement of a namespaced constant' => <<<'PHP'
        <?php

        use const Foo\BAR as A;

        ----
        <?php

        namespace Humbug;

        use const Humbug\Foo\BAR as A;

        PHP,

    'Aliased use statement of an already prefixed namespaced constant' => <<<'PHP'
        <?php

        use const Humbug\Foo\BAR as A;

        ----
        <?php

        namespace Humbug;

        use const Humbug\Foo\BAR as A;

        PHP,

    'Aliased use statement of an exposed namespaced constant' => SpecWithConfig::create(
        exposeConstants: ['Foo\BAR'],
        spec: <<<'PHP'
            <?php

            use const Foo\BAR as A;

            ----
            <?php

            namespace Humbug;

            use const Foo\BAR as A;

            PHP,
    ),

    'Aliased use statement of an internal constant' => <<<'PHP'
        <?php

        use const PHP_EOL as EOL;
        ----
        <?php

        namespace Humbug;

        use const PHP_EOL as EOL;

        PHP,

    'Aliased use statement of an excluded constant' => SpecWithConfig::create(
        excludeConstants: ['FOO'],
        spec: <<<'PHP'
            <?php

            use const FOO as A;
            ----
            <?php

            namespace Humbug;

            use const FOO as A;

            PHP,
    ),
];
