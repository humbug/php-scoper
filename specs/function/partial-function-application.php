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

// https://wiki.php.net/rfc/partial_function_application_v2
return [
    'meta' => new Meta(
        title: 'Partial function application (PHP 8.6)',
    ),

    'Partial application in the global namespace' => <<<'PHP'
        <?php

        $f = foo(1, ?, 3);
        $f = \foo(?, ...);
        $f = strlen(?);
        $f = \clamp(?, min: 0, max: 10);
        $f = A::create(?, 2);
        $f = \A::create(...);
        $f = $this->foo(?, ?);

        ----
        <?php

        namespace Humbug;

        $f = foo(1, ?, 3);
        $f = \Humbug\foo(?, ...);
        $f = \strlen(?);
        $f = \clamp(?, min: 0, max: 10);
        $f = A::create(?, 2);
        $f = \Humbug\A::create(...);
        $f = $this->foo(?, ?);

        PHP,

    'Partial application in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use function Other\process;
        use X\A;

        $f = foo(1, ?, 3);
        $f = \Other\foo(?, ...);
        $f = process(?, flag: true);
        $f = str_replace('a', 'b', ?);
        $f = \str_replace('a', 'b', ?);
        $f = clamp(?, min: 0, max: 10);
        $f = A::create(?, 2);
        $f = \X\A::create(?, ...);
        $f = $this->foo(?, ?);
        $f = array_map(\Acme\transform(?, 'x'), $items);

        ----
        <?php

        namespace Humbug\Acme;

        use function Humbug\Other\process;
        use Humbug\X\A;

        $f = foo(1, ?, 3);
        $f = \Humbug\Other\foo(?, ...);
        $f = process(?, flag: true);
        $f = str_replace('a', 'b', ?);
        $f = \str_replace('a', 'b', ?);
        $f = clamp(?, min: 0, max: 10);
        $f = A::create(?, 2);
        $f = \Humbug\X\A::create(?, ...);
        $f = $this->foo(?, ?);
        $f = array_map(\Humbug\Acme\transform(?, 'x'), $items);

        PHP,

    'Partial application of an exposed function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $f = \Acme\foo(?, 2);

            ----
            <?php

            namespace Humbug\Acme;

            $f = \Humbug\Acme\foo(?, 2);

            PHP,
    ),
];
