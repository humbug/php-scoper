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
        title: 'Cast expressions',
    ),

    'Cast of a variable in the global scope' => <<<'PHP'
        <?php

        $x = new stdClass();

        (bool) $x;
        (int) $x;
        (float) $x;
        (array) $x;
        (object) $x;
        ----
        <?php

        namespace Humbug;

        $x = new \stdClass();
        (bool) $x;
        (int) $x;
        (float) $x;
        (array) $x;
        (object) $x;

        PHP,

    // https://wiki.php.net/rfc/marking_return_value_as_important
    'Void cast (PHP 8.5)' => SpecWithConfig::create(
        phpVersionUsed: 80_500,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use function X\compute;

            (void) compute();
            (void) \X\other();
            (void) local();
            (void) \strlen('x');

            ----
            <?php

            namespace Humbug\Acme;

            use function Humbug\X\compute;

            (void) compute();
            (void) \Humbug\X\other();
            (void) local();
            (void) \strlen('x');

            PHP,
    ),
];
