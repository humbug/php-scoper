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
        title: 'String literal used as an argument of a dynamic function call',
    ),

    'Namespaced class in a namespace' => <<<'PHP'
        <?php

        namespace App;

        ($this->colorize)('Acme\Foo');
        $callback('Acme\Foo');

        ----
        <?php

        namespace Humbug\App;

        ($this->colorize)('Humbug\Acme\Foo');
        $callback('Humbug\Acme\Foo');

        PHP,

    'Global strings and array callables in the global scope' => <<<'PHP'
        <?php

        ($this->colorize)('fg-green', '✔');
        ($this->colorize)(['Soft', 'autoload']);
        ($this->colorize)(['\\Soft', 'autoload']);

        ----
        <?php

        namespace Humbug;

        ($this->colorize)('fg-green', '✔');
        ($this->colorize)(['Soft', 'autoload']);
        ($this->colorize)(['\\Soft', 'autoload']);

        PHP,
];
