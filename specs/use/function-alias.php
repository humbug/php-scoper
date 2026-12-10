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
        title: 'Aliased use statements of functions',
    ),

    'Aliased use statement of a global function' => <<<'PHP'
        <?php

        use function foo as greet;

        ----
        <?php

        namespace Humbug;

        use function Humbug\foo as greet;

        PHP,

    'Aliased use statement of an already prefixed global function' => <<<'PHP'
        <?php

        use function Humbug\foo as greet;

        ----
        <?php

        namespace Humbug;

        use function Humbug\foo as greet;

        PHP,

    'Aliased use statement of a namespaced function' => <<<'PHP'
        <?php

        use function Foo\bar as greet;

        ----
        <?php

        namespace Humbug;

        use function Humbug\Foo\bar as greet;

        PHP,

    'Aliased use statement of an already prefixed namespaced function' => <<<'PHP'
        <?php

        use function Humbug\Foo\bar as greet;

        ----
        <?php

        namespace Humbug;

        use function Humbug\Foo\bar as greet;

        PHP,

    'Unused aliased use statement of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Foo\bar'],
        spec: <<<'PHP'
            <?php

            use function Foo\bar as greet;

            ----
            <?php

            namespace Humbug;

            use function Humbug\Foo\bar as greet;

            PHP,
    ),

    'Aliased use statement of an internal function' => <<<'PHP'
        <?php

        use function is_array as isArray;
        ----
        <?php

        namespace Humbug;

        use function is_array as isArray;

        PHP,

    'Aliased use statement of an excluded function' => SpecWithConfig::create(
        excludeFunctions: ['foo'],
        spec: <<<'PHP'
            <?php

            use function foo as greet;
            ----
            <?php

            namespace Humbug;

            use function foo as greet;

            PHP,
    ),

    'Aliased use statement of an exposed namespaced function' => SpecWithConfig::create(
        exposeFunctions: ['Foo\bar'],
        expectedRecordedFunctions: [
            ['Foo\bar', 'Humbug\Foo\bar'],
        ],
        spec: <<<'PHP'
            <?php

            use function Foo\bar as greet;

            greet();
            ----
            <?php

            namespace Humbug;

            use function Humbug\Foo\bar as greet;
            greet();

            PHP,
    ),

    'Aliased use statement of a function of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            use function Acme\foo as greet;
            ----
            <?php

            namespace Humbug;

            use function Acme\foo as greet;

            PHP,
    ),
];
