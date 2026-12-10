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

// https://wiki.php.net/rfc/new_without_parentheses
return [
    'meta' => new Meta(
        title: 'Dereferencing a new expression without parentheses (PHP 8.4)',
        phpVersionUsed: 80_400,
    ),

    'New expression dereferenced without parentheses in the global scope' => <<<'PHP'
        <?php

        $a = new Builder()->build();
        $b = new \X\Builder()::VERSION;
        $c = new ArrayObject([])->count();

        ----
        <?php

        namespace Humbug;

        $a = new Builder()->build();
        $b = new \Humbug\X\Builder()::VERSION;
        $c = new \ArrayObject([])->count();

        PHP,

    'New expression dereferenced without parentheses in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Builder;

        $a = new Builder()->build();
        $b = new \X\Builder()::VERSION;
        $c = new Builder()?->name;
        $d = new Builder()['key'];
        $e = new Builder()::create();
        $f = new class () {}->run();

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Builder;

        $a = new Builder()->build();
        $b = new \Humbug\X\Builder()::VERSION;
        $c = new Builder()?->name;
        $d = new Builder()['key'];
        $e = new Builder()::create();
        $f = new class () {}->run();

        PHP,

    'New expression dereferenced without parentheses printed for a PHP version before 8.4' => SpecWithConfig::create(
        phpVersionUsed: 80_200,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $a = new \X\Builder()->build();

            ----
            <?php

            namespace Humbug\Acme;

            $a = new \Humbug\X\Builder()->build();

            PHP,
    ),
];
