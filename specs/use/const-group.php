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
        title: 'Group use statements of constants',
    ),

    'Group use statements of namespaced constants' => <<<'PHP'
        <?php

        use const A\{B};
        use const A\{B\C, D};
        use const \A\B\{C\D as ABCD, E};

        B;
        C;
        D;
        ABCD;
        E;

        ----
        <?php

        namespace Humbug;

        use const Humbug\A\B;
        use const Humbug\A\B\C;
        use const Humbug\A\D;
        use const Humbug\A\B\C\D as ABCD;
        use const Humbug\A\B\E;
        B;
        C;
        D;
        ABCD;
        E;

        PHP,

    'Group use statement of excluded and exposed constants' => SpecWithConfig::create(
        excludeConstants: ['Foo\BAR'],
        exposeConstants: ['Foo\BAZ'],
        spec: <<<'PHP'
            <?php

            use const Foo\{BAR, BAZ, QUX};

            BAR;
            BAZ;
            QUX;
            ----
            <?php

            namespace Humbug;

            use const Foo\BAR;
            use const Foo\BAZ;
            use const Humbug\Foo\QUX;
            BAR;
            BAZ;
            QUX;

            PHP,
    ),
];
