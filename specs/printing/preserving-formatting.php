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
        title: 'Printing of the scoped code preserving the formatting',
    ),

    // TODO: the result is invalid PHP: the namespace declaration must come before any inline HTML.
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

    'Name made FQ: the name is printed anew' => <<<'PHP'
        <?php

        Reflector::MAIN_CONST;
        ----
        <?php

        namespace Humbug;

        \Reflector::MAIN_CONST;

        PHP,

    'Group use statement split into use statements: the statements are printed anew' => <<<'PHP'
        <?php

        use A\B\{C\D, function b\c, const D};
        ----
        <?php

        namespace Humbug;

        use Humbug\A\B\C\D;
        use function Humbug\A\B\b\c;
        use const Humbug\A\B\D;

        PHP,

    'Exposed class: the appended class alias statement is printed anew' => SpecWithConfig::create(
        exposeClasses: ['Acme\Foo'],
        expectedRecordedClasses: [
            ['Acme\Foo', 'Humbug\Acme\Foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            class Foo {}
            ----
            <?php

            namespace Humbug\Acme;

            class Foo {}
            \class_alias('Humbug\Acme\Foo', 'Acme\Foo', \false);

            PHP,
    ),

    'Excluded function declared if it does not exist: the rewritten condition is printed anew' => SpecWithConfig::create(
        excludeFunctions: ['new_php20_function'],
        expectedRecordedFunctions: [
            ['new_php20_function', 'Humbug\new_php20_function'],
        ],
        spec: <<<'PHP'
            <?php

            if (false === function_exists('new_php20_function')) {
               function new_php20_function() {}
            }
            ----
            <?php

            namespace Humbug;

            if (\false === \function_exists('new_php20_function') && !\function_exists('Humbug\new_php20_function')) {
               function new_php20_function() {}
            }

            PHP,
    ),
];
