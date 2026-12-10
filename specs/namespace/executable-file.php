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
        title: 'Statements in the global scope of executable files, e.g. of PHPUnit',
    ),

    'Statements after declare(strict_types=1) in the global scope' => <<<'PHP'
        <?php declare(strict_types=1);

        if (\true) {
            echo "yo";
        }

        if (\false) {
            echo "oy";
        }

        ----
        <?php declare(strict_types=1);
        namespace Humbug;

        if (\true) {
            echo "yo";
        }
        if (\false) {
            echo "oy";
        }

        PHP,

    'Statements after a hashbang and declare(strict_types=1) in the global scope' => <<<'PHP'
        #!/usr/bin/env php
        <?php declare(strict_types=1);

        if (\true) {
            echo "yo";
        }

        if (\false) {
            echo "oy";
        }

        ----
        #!/usr/bin/env php
        <?php declare(strict_types=1);
        namespace Humbug;

        if (\true) {
            echo "yo";
        }
        if (\false) {
            echo "oy";
        }

        PHP,
];
