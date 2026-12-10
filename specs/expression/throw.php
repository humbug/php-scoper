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
        title: 'Throw expressions',
    ),

    'Throw expressions in the global scope' => <<<'PHP'
        <?php

        $a = $x ?? throw new \X\Boom();
        $b = $x ?: throw new Boom();
        $c = fn () => throw new \RuntimeException();

        ----
        <?php

        namespace Humbug;

        $a = $x ?? throw new \Humbug\X\Boom();
        $b = $x ?: throw new Boom();
        $c = fn () => throw new \RuntimeException();

        PHP,

    'Throw expressions in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Boom;

        $a = $x ?? throw new Boom();
        $b = $x ?: throw new \X\Other();
        $c = fn () => throw new \RuntimeException();
        $d = $x ?? throw new Local();

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Boom;

        $a = $x ?? throw new Boom();
        $b = $x ?: throw new \Humbug\X\Other();
        $c = fn () => throw new \RuntimeException();
        $d = $x ?? throw new Local();

        PHP,
];
