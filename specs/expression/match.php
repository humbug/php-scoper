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
        title: 'Match expressions',
    ),

    'Match expression in the global scope' => <<<'PHP'
        <?php

        $r = match ($s) {
            Status::A => new Baz(),
            \X\Status::B => \X\fn(),
            default => strlen('x'),
        };

        ----
        <?php

        namespace Humbug;

        $r = match ($s) {
            Status::A => new Baz(),
            \Humbug\X\Status::B => \Humbug\X\fn(),
            default => \strlen('x'),
        };

        PHP,

    'Match expression in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Status;

        $r = match (true) {
            $a instanceof Foo, $a instanceof \X\Bar => Status::A,
            default => throw new \X\Boom(),
        };
        $r = match ($s) {
            Status::A => new Baz(),
            \X\Status::B => \X\fn(),
            default => strlen('x'),
        };

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Status;

        $r = match (true) {
            $a instanceof Foo, $a instanceof \Humbug\X\Bar => Status::A,
            default => throw new \Humbug\X\Boom(),
        };
        $r = match ($s) {
            Status::A => new Baz(),
            \Humbug\X\Status::B => \Humbug\X\fn(),
            default => strlen('x'),
        };

        PHP,
];
