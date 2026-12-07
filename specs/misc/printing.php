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
        title: 'Printing of the scoped code',
    ),

    'Inline HTML with short echo tags: the formatting is not preserved' => <<<'PHP'
        <div class="<?= $class ?>">
            <?php foreach ($items as $item) { ?>
                <span><?= \Acme\escape($item); ?></span>
            <?php } ?>
        </div>
        ----
        <div class="<?php
        namespace Humbug;

        echo $class;
        ?>">
            <?php
        foreach ($items as $item) {
            ?>
                <span><?php
            echo \Humbug\Acme\escape($item);
            ?></span>
            <?php
        }
        ?>
        </div><?php

        PHP,

    'Closing tag: the formatting is not preserved' => <<<'PHP'
        <?php

        echo 'Hello';

        \Acme\foo( 'world' );
        ?>
        ----
        <?php

        namespace Humbug;

        echo 'Hello';
        \Humbug\Acme\foo('world');

        PHP,

    'Formatting is preserved' => <<<'PHP'
        <?php

        namespace Acme;

        class Foo   extends Bar {
            public function __construct( private   int $x ) {}
        }

        $foo = new Foo( 1 );
        ----
        <?php

        namespace Humbug\Acme;

        class Foo   extends Bar {
            public function __construct( private   int $x ) {}
        }

        $foo = new Foo( 1 );

        PHP,
];
