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

// https://wiki.php.net/rfc/dynamic_class_constant_fetch
return [
    'meta' => new Meta(
        title: 'Dynamic class constant fetch (PHP 8.3)',
        phpVersionUsed: 80_300,
    ),

    'Class constant fetch with a dynamic name in the global scope' => <<<'PHP'
        <?php

        $a = Foo::{$name};
        $b = X\Foo::{'A'};
        $c = \X\Foo::{$name};
        $d = \DateTimeInterface::{'ATOM'};

        ----
        <?php

        namespace Humbug;

        $a = Foo::{$name};
        $b = X\Foo::{'A'};
        $c = \Humbug\X\Foo::{$name};
        $d = \DateTimeInterface::{'ATOM'};

        PHP,

    'Class constant fetch with a dynamic name in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Status;

        $a = Status::{$name};
        $b = Foo::{'A'};
        $c = \X\Foo::{$name};
        $d = \DateTimeInterface::{'ATOM'};

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Status;

        $a = Status::{$name};
        $b = Foo::{'A'};
        $c = \Humbug\X\Foo::{$name};
        $d = \DateTimeInterface::{'ATOM'};

        PHP,
];
