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

// clone() and exit() are internal functions: with more than a plain argument,
// the parser reads them as regular function calls. They must never be prefixed.
// https://wiki.php.net/rfc/clone_with_v2
// https://wiki.php.net/rfc/exit-as-function
return [
    'meta' => new Meta(
        title: 'Function calls of clone() and exit() (PHP 8.4 and 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Function calls of clone() and exit() in the global scope' => <<<'PHP'
        <?php

        $a = clone $p;
        $b = clone($p);
        $c = clone($p, ['x' => 1]);
        $d = clone(object: $p, withProperties: ['x' => Point::ORIGIN]);
        $e = array_map(clone(...), $points);

        exit(status: 1);

        ----
        <?php

        namespace Humbug;

        $a = clone $p;
        $b = clone($p);
        $c = \clone($p, ['x' => 1]);
        $d = \clone(object: $p, withProperties: ['x' => Point::ORIGIN]);
        $e = \array_map(\clone(...), $points);
        \exit(status: 1);

        PHP,

    'Function calls of clone() and exit() in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Point;

        $a = clone $p;
        $b = clone($p);
        $c = clone($p, ['x' => 1]);
        $d = clone(object: $p, withProperties: ['x' => Point::ORIGIN]);
        $e = array_map(clone(...), $points);
        $f = \clone($p, ['x' => 1]);

        exit(status: 1);
        exit(1);
        die('message');

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Point;

        $a = clone $p;
        $b = clone($p);
        $c = clone($p, ['x' => 1]);
        $d = clone(object: $p, withProperties: ['x' => Point::ORIGIN]);
        $e = array_map(clone(...), $points);
        $f = \clone($p, ['x' => 1]);

        exit(status: 1);
        exit(1);
        die('message');

        PHP,
];
