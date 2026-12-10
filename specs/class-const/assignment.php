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
        title: 'Class constant fetch assigned to a variable',
    ),

    'Class constant fetch assigned to a variable in the global scope' => <<<'PHP'
        <?php

        $x = DIRECTORY_SEPARATOR;
        $x = Client::class;
        $x = Client::VERSION;
        $x = \Client::class;
        $x = \Client::VERSION;
        $x = Guzzle\Client::class;
        $x = Guzzle\Client::VERSION;
        $x = \Guzzle\Client::class;
        $x = \Guzzle\Client::VERSION;

        ----
        <?php

        namespace Humbug;

        $x = \DIRECTORY_SEPARATOR;
        $x = Client::class;
        $x = Client::VERSION;
        $x = \Humbug\Client::class;
        $x = \Humbug\Client::VERSION;
        $x = Guzzle\Client::class;
        $x = Guzzle\Client::VERSION;
        $x = \Humbug\Guzzle\Client::class;
        $x = \Humbug\Guzzle\Client::VERSION;

        PHP,

    'Class constant fetch assigned to a variable in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x = DIRECTORY_SEPARATOR;
        $x = Client::class;
        $x = Client::VERSION;
        $x = \Client::class;
        $x = \Client::VERSION;
        $x = Guzzle\Client::class;
        $x = Guzzle\Client::VERSION;
        $x = \Guzzle\Client::class;
        $x = \Guzzle\Client::VERSION;

        ----
        <?php

        namespace Humbug\Acme;

        $x = DIRECTORY_SEPARATOR;
        $x = Client::class;
        $x = Client::VERSION;
        $x = \Humbug\Client::class;
        $x = \Humbug\Client::VERSION;
        $x = Guzzle\Client::class;
        $x = Guzzle\Client::VERSION;
        $x = \Humbug\Guzzle\Client::class;
        $x = \Humbug\Guzzle\Client::VERSION;

        PHP,
];
