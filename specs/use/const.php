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
        title: 'Use statements of constants',
    ),

    'Use statement of a global constant' => <<<'PHP'
        <?php

        use const FOO;

        ----
        <?php

        namespace Humbug;

        use const Humbug\FOO;

        PHP,

    'Use statement of a global constant with the global constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        spec: <<<'PHP'
            <?php

            use const FOO;

            ----
            <?php

            namespace Humbug;

            use const FOO;

            PHP,
    ),

    'Use statement of an internal constant' => <<<'PHP'
        <?php

        use const DIRECTORY_SEPARATOR;

        ----
        <?php

        namespace Humbug;

        use const DIRECTORY_SEPARATOR;

        PHP,

    'Use statement of an already prefixed global constant' => <<<'PHP'
        <?php

        use const Humbug\FOO;

        ----
        <?php

        namespace Humbug;

        use const Humbug\FOO;

        PHP,

    'Use statement of a namespaced constant' => <<<'PHP'
        <?php

        use const Foo\BAR;

        ----
        <?php

        namespace Humbug;

        use const Humbug\Foo\BAR;

        PHP,

    'Use statement of an already prefixed namespaced constant' => <<<'PHP'
        <?php

        use const Humbug\Foo\BAR;

        ----
        <?php

        namespace Humbug;

        use const Humbug\Foo\BAR;

        PHP,

    'Use statement of an exposed namespaced constant' => SpecWithConfig::create(
        exposeConstants: ['Foo\BAR'],
        spec: <<<'PHP'
            <?php

            use const Foo\BAR;

            ----
            <?php

            namespace Humbug;

            use const Foo\BAR;

            PHP,
    ),

    'Use statement of a namespaced constant not matched by an exposing regex' => SpecWithConfig::create(
        exposeConstants: ['/^Foo\\\Baru.*$/'],
        spec: <<<'PHP'
            <?php

            use const Foo\BAR;

            ----
            <?php

            namespace Humbug;

            use const Humbug\Foo\BAR;

            PHP,
    ),

    'Use statement of a namespaced constant exposed with a regex' => SpecWithConfig::create(
        exposeConstants: ['/^Foo\\\BA.*$/'],
        spec: <<<'PHP'
            <?php

            use const Foo\BAR;
            ----
            <?php

            namespace Humbug;

            use const Foo\BAR;

            PHP,
    ),

    'Use statement of a constant of an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            use const Acme\FOO;
            ----
            <?php

            namespace Humbug;

            use const Acme\FOO;

            PHP,
    ),

    'Use statement in a namespace' => <<<'PHP'
        <?php

        namespace A;

        use const Foo\QUX;
        use const PHP_EOL;
        ----
        <?php

        namespace Humbug\A;

        use const Humbug\Foo\QUX;
        use const PHP_EOL;

        PHP,

    'Use statement of a constant of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            use const Acme\FOO;
            ----
            <?php

            namespace Humbug;

            use const Acme\FOO;

            PHP,
    ),
];
