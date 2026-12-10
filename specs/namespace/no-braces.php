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

return [
    'meta' => new Meta(
        title: 'Namespace declarations without braces',
    ),

    'Single-level namespace' => <<<'PHP'
        <?php

        namespace Foo;

        ----
        <?php

        namespace Humbug\Foo;

        PHP,

    'Two-level namespace' => <<<'PHP'
        <?php

        namespace Foo\Bar;

        ----
        <?php

        namespace Humbug\Foo\Bar;

        PHP,

    'Already prefixed two-level namespace' => <<<'PHP'
        <?php

        namespace Humbug\Foo\Bar;

        ----
        <?php

        namespace Humbug\Foo\Bar;

        PHP,

    'Already prefixed single-level namespace' => <<<'PHP'
        <?php

        namespace Humbug\Foo;

        ----
        <?php

        namespace Humbug\Foo;

        PHP,
];
