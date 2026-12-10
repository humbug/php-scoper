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
        title: 'Group use statements of functions',
    ),

    'Group use statements of namespaced functions' => <<<'PHP'
        <?php

        use function A\{b};
        use function A\{B\c, d};
        use function \A\B\{C\g, e};

        b();
        c();
        d();
        g();
        e();

        ----
        <?php

        namespace Humbug;

        use function Humbug\A\b;
        use function Humbug\A\B\c;
        use function Humbug\A\d;
        use function Humbug\A\B\C\g;
        use function Humbug\A\B\e;
        b();
        c();
        d();
        g();
        e();

        PHP,

    'Group use statement of an excluded function' => SpecWithConfig::create(
        excludeFunctions: ['Foo\bar'],
        spec: <<<'PHP'
            <?php

            use function Foo\{bar, baz};
            ----
            <?php

            namespace Humbug;

            use function Foo\bar;
            use function Humbug\Foo\baz;

            PHP,
    ),

    'Group use statement of functions of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            use function Acme\{a, b as c};
            ----
            <?php

            namespace Humbug;

            use function Acme\a;
            use function Acme\b as c;

            PHP,
    ),
];
