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
        title: 'Aliased use statements of classes',
    ),

    'Aliased use statement of a global class' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as A;

        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as A;

        PHP,

    'FQ aliased use statement of a global class' => <<<'PHP'
        <?php

        class Foo {}

        use \Foo as A;

        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as A;

        PHP,

    'Aliased use statement of an internal class' => <<<'PHP'
        <?php

        use ArrayIterator as A;

        ----
        <?php

        namespace Humbug;

        use ArrayIterator as A;

        PHP,

    'FQ aliased use statement of an internal class' => <<<'PHP'
        <?php

        use \ArrayIterator as A;

        ----
        <?php

        namespace Humbug;

        use \ArrayIterator as A;

        PHP,

    'Aliased use statement of a namespaced class' => <<<'PHP'
        <?php

        use Foo\Bar as A;

        ----
        <?php

        namespace Humbug;

        use Humbug\Foo\Bar as A;

        PHP,

    'Aliased use statement of an already prefixed namespaced class' => <<<'PHP'
        <?php

        use Humbug\Foo\Bar as A;

        ----
        <?php

        namespace Humbug;

        use Humbug\Foo\Bar as A;

        PHP,

    'Aliased use statement of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['Foo\Bar'],
        spec: <<<'PHP'
            <?php

            use Foo\Bar as A;

            ----
            <?php

            namespace Humbug;

            use Humbug\Foo\Bar as A;

            PHP,
    ),

    'Aliased use statement of an excluded class' => SpecWithConfig::create(
        excludeClasses: ['Foo\Bar'],
        spec: <<<'PHP'
            <?php

            use Foo\Bar as A;
            ----
            <?php

            namespace Humbug;

            use Foo\Bar as A;

            PHP,
    ),

    // TODO: `use Acme as A;` should not be prefixed since `Acme` is excluded: `A\Foo` now resolves to `Humbug\Acme\Foo`, which does not exist.
    'Aliased use statement of an excluded namespace used as a prefix in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace X;

            use Acme as A;

            new A\Foo();
            ----
            <?php

            namespace Humbug\X;

            use Humbug\Acme as A;

            new A\Foo();

            PHP,
    ),

    // TODO: `use Random as R;` should not be prefixed since `Random` is an internal namespace: `R\Randomizer` now resolves to `Humbug\Random\Randomizer`, which does not exist.
    'Aliased use statement of an internal namespace used as a prefix in the global scope' => <<<'PHP'
        <?php

        use Random as R;

        R\Randomizer::class;
        ----
        <?php

        namespace Humbug;

        use Humbug\Random as R;
        R\Randomizer::class;

        PHP,
];
