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
        title: 'String literal used as a function argument of constant-related functions',
    ),

    'Namespaced constant and class constant in a namespace' => <<<'PHP'
        <?php

        namespace App;

        constant('Acme\\FOO');
        defined('Acme\\FOO');
        defined('\\Acme\\Foo::BAR');

        ----
        <?php

        namespace Humbug\App;

        constant('Humbug\Acme\FOO');
        defined('Humbug\Acme\FOO');
        defined('Humbug\Acme\Foo::BAR');

        PHP,

    'Excluded constants and constant of an excluded class' => SpecWithConfig::create(
        excludeClasses: ['Acme\ExcludedClass'],
        excludeConstants: ['Acme\EXCLUDED_CONST', 'GLOBAL_EXCLUDED_CONST'],
        spec: <<<'PHP'
            <?php

            defined('Acme\\EXCLUDED_CONST');
            defined('GLOBAL_EXCLUDED_CONST');
            defined('Acme\\ExcludedClass::FOO');

            ----
            <?php

            namespace Humbug;

            \defined('Acme\\EXCLUDED_CONST');
            \defined('GLOBAL_EXCLUDED_CONST');
            \defined('Acme\\ExcludedClass::FOO');

            PHP,
    ),
];
