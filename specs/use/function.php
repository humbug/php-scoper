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
        title: 'Use statements of functions',
    ),

    'Use statement of a global function' => <<<'PHP'
        <?php

        use function foo;

        ----
        <?php

        namespace Humbug;

        use function Humbug\foo;

        PHP,

    'Use statement of an internal function' => <<<'PHP'
        <?php

        use function is_array;

        ----
        <?php

        namespace Humbug;

        use function is_array;

        PHP,

    'Use statement of an already prefixed global function' => <<<'PHP'
        <?php

        use function Humbug\foo;

        ----
        <?php

        namespace Humbug;

        use function Humbug\foo;

        PHP,

    'Use statement of a namespaced function' => <<<'PHP'
        <?php

        use function Foo\bar;

        ----
        <?php

        namespace Humbug;

        use function Humbug\Foo\bar;

        PHP,

    'Use statement of an already prefixed namespaced function' => <<<'PHP'
        <?php

        use function Humbug\Foo\bar;

        ----
        <?php

        namespace Humbug;

        use function Humbug\Foo\bar;

        PHP,

    'Unused use statement of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Foo\bar'],
        spec: <<<'PHP'
            <?php

            use function Foo\bar;

            ----
            <?php

            namespace Humbug;

            use function Humbug\Foo\bar;

            PHP,
    ),

    'Use statement of an internal function with a different case' => <<<'PHP'
        <?php

        use function IS_ARRAY;
        ----
        <?php

        namespace Humbug;

        use function IS_ARRAY;

        PHP,

    'Use statement of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Foo\bar'],
        expectedRecordedFunctions: [
            ['Foo\bar', 'Humbug\Foo\bar'],
        ],
        spec: <<<'PHP'
            <?php

            use function Foo\bar;

            bar();
            ----
            <?php

            namespace Humbug;

            use function Humbug\Foo\bar;
            bar();

            PHP,
    ),

    'Use statement of a function of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            use function Acme\foo;
            ----
            <?php

            namespace Humbug;

            use function Acme\foo;

            PHP,
    ),

    'Use statement in a namespace' => <<<'PHP'
        <?php

        namespace A;

        use function Foo\baz;
        use function is_array;
        ----
        <?php

        namespace Humbug\A;

        use function Humbug\Foo\baz;
        use function is_array;

        PHP,
];
