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
        title: 'Constant fetch of a namespaced constant with a two-part name partially imported with an aliased use statement in a namespace',
    ),

    'Constant fetch of a namespaced constant partially imported with an aliased use statement' => <<<'PHP'
        <?php

        namespace A;

        use Foo as B;

        B\DUMMY_CONST;
        ----
        <?php

        namespace Humbug\A;

        use Humbug\Foo as B;

        B\DUMMY_CONST;

        PHP,

    'Constant fetch of an exposed namespaced constant partially imported with an aliased use statement' => SpecWithConfig::create(
        exposeConstants: ['Foo\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            namespace A;

            use Foo as B;

            B\DUMMY_CONST;
            ----
            <?php

            namespace Humbug\A;

            use Humbug\Foo as B;

            \Foo\DUMMY_CONST;

            PHP,
    ),
];
