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
        title: 'Group use statements of classes',
    ),

    'Group use statements of namespaced classes' => <<<'PHP'
        <?php

        use A\{B};
        use A\{B\C, D};
        use \A\B\{C\D as ABCD, E};

        B::class;
        C::class;
        D::class;
        ABCD::class;
        E::class;

        ----
        <?php

        namespace Humbug;

        use Humbug\A\B;
        use Humbug\A\B\C;
        use Humbug\A\D;
        use Humbug\A\B\C\D as ABCD;
        use Humbug\A\B\E;
        B::class;
        C::class;
        D::class;
        ABCD::class;
        E::class;

        PHP,

    'Group use statements of already prefixed namespaced classes' => <<<'PHP'
        <?php

        use Humbug\A\{B};
        use Humbug\A\{B\C, D};
        use \Humbug\A\B\{C\E, F};

        ----
        <?php

        namespace Humbug;

        use Humbug\A\B;
        use Humbug\A\B\C;
        use Humbug\A\D;
        use Humbug\A\B\C\E;
        use Humbug\A\B\F;

        PHP,

    'Group use statements of exposed and non-exposed namespaced classes' => SpecWithConfig::create(
        exposeClasses: [
            'A\B',
            'A\B\C',
        ],
        spec: <<<'PHP'
            <?php

            use A\{B};
            use A\{B\C, D};
            use \A\B\{C\G, E};

            B::class;
            C::class;
            D::class;
            G::class;
            E::class;

            ----
            <?php

            namespace Humbug;

            use Humbug\A\B;
            use Humbug\A\B\C;
            use Humbug\A\D;
            use Humbug\A\B\C\G;
            use Humbug\A\B\E;
            B::class;
            C::class;
            D::class;
            G::class;
            E::class;

            PHP,
    ),

    'Group use statement of internal and user classes' => <<<'PHP'
        <?php

        use Dom\{HTMLDocument, Foo};
        ----
        <?php

        namespace Humbug;

        use Dom\HTMLDocument;
        use Humbug\Dom\Foo;

        PHP,

    'Group use statement of an excluded class' => SpecWithConfig::create(
        excludeClasses: ['Foo\Bar'],
        spec: <<<'PHP'
            <?php

            use Foo\{Bar, Baz as C};
            ----
            <?php

            namespace Humbug;

            use Foo\Bar;
            use Humbug\Foo\Baz as C;

            PHP,
    ),
];
