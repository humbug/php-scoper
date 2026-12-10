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
        title: 'String literal used as a static call argument',
    ),

    'Namespaced class on a variable class' => <<<'PHP'
        <?php

        $fooFactory::create('Acme\Foo');

        ----
        <?php

        namespace Humbug;

        $fooFactory::create('Humbug\Acme\Foo');

        PHP,

    'Global class on a variable class' => <<<'PHP'
        <?php

        $fooFactory::create('Foo');

        ----
        <?php

        namespace Humbug;

        $fooFactory::create('Foo');

        PHP,

    'Namespaced class on DateTime' => <<<'PHP'
        <?php

        DateTime::create('Acme\Foo');

        ----
        <?php

        namespace Humbug;

        \DateTime::create('Humbug\Acme\Foo');

        PHP,

    'Global class on DateTime' => <<<'PHP'
        <?php

        DateTime::create('Foo');

        ----
        <?php

        namespace Humbug;

        \DateTime::create('Foo');

        PHP,
];
