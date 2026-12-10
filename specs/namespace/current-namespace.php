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
        title: 'Current namespace references with __NAMESPACE__ and namespace-relative names',
    ),

    '__NAMESPACE__ in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        echo __NAMESPACE__;
        $class = __NAMESPACE__.'\Foo';

        ----
        <?php

        namespace Humbug\Acme;

        echo __NAMESPACE__;
        $class = __NAMESPACE__.'\Foo';

        PHP,

    '__NAMESPACE__ in the global scope' => <<<'PHP'
        <?php

        echo __NAMESPACE__;
        $class = __NAMESPACE__.'\Foo';

        ----
        <?php

        namespace Humbug;

        echo __NAMESPACE__;
        $class = __NAMESPACE__.'\Foo';

        PHP,

    'Namespace-relative names in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        new namespace\Foo();
        namespace\foo();
        echo namespace\BAR;

        ----
        <?php

        namespace Humbug\Acme;

        new namespace\Foo();
        namespace\foo();
        echo namespace\BAR;

        PHP,
];
