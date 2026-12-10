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
        title: 'Symbols exposed with a regex',
    ),

    'Declaration and usages of functions exposed with a regex' => SpecWithConfig::create(
        exposeFunctions: ['/^Acme\\\b.*$/'],
        expectedRecordedFunctions: [
            ['Acme\bar', 'Humbug\Acme\bar'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            function bar() {}
            function foo() {}

            bar();
            \Acme\bar();
            foo();

            ----
            <?php

            namespace Humbug\Acme;

            function bar() {}
            function foo() {}

            bar();
            \Humbug\Acme\bar();
            foo();

            PHP,
    ),

    'Usages of functions and constants exposed with a regex in a namespace' => SpecWithConfig::create(
        exposeConstants: ['/^Acme\\\BAR$/'],
        exposeFunctions: ['/^Acme\\\f.*$/'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace App;

            \Acme\foo();
            echo \Acme\BAR;
            echo \Acme\BAZ;

            ----
            <?php

            namespace Humbug\App;

            \Humbug\Acme\foo();
            echo \Acme\BAR;
            echo \Humbug\Acme\BAZ;

            PHP,
    ),
];
