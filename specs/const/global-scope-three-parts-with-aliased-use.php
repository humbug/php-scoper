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
        title: 'Constant fetch of a namespaced constant with a three-part name partially imported with an aliased use statement in the global scope',
    ),

    'Constant fetch of a namespaced constant partially imported with an aliased use statement' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as A;

        A\Bar\DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as A;
        A\Bar\DUMMY_CONST;

        PHP,

    'FQ constant fetch of a namespaced constant whose first part is the same as an alias' => <<<'PHP'
        <?php

        class Foo {}

        use Foo as A;

        \A\Bar\DUMMY_CONST;
        ----
        <?php

        namespace Humbug;

        class Foo {}
        use Humbug\Foo as A;
        \Humbug\A\Bar\DUMMY_CONST;

        PHP,

    'Constant fetch of an exposed namespaced constant partially imported with an aliased use statement' => SpecWithConfig::create(
        exposeConstants: ['Foo\Bar\DUMMY_CONST'],
        spec: <<<'PHP'
            <?php

            class Foo {}

            use Foo as A;

            A\Bar\DUMMY_CONST;
            ----
            <?php

            namespace Humbug;

            class Foo {}
            use Humbug\Foo as A;
            \Foo\Bar\DUMMY_CONST;

            PHP,
    ),
];
