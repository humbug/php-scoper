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
        minPhpVersion: 70_400,
        title: 'Arrow function in the global namespace',
    ),

    'Declaration of arrow functions with typed parameters and return types in the global scope' => <<<'PHP'
        <?php

        fn ($x) => $x;
        fn (int $x) => $x;
        fn (int $x): int => $x;
        fn (Foo $x): Bar => $x;
        fn (DateTimeImmutable $x): Closure => $x;
        ----
        <?php

        namespace Humbug;

        fn ($x) => $x;
        fn (int $x) => $x;
        fn (int $x): int => $x;
        fn (Foo $x): Bar => $x;
        fn (\DateTimeImmutable $x): \Closure => $x;

        PHP,

    'Declaration of arrow functions with typed parameters and return types in the global scope with the global classes and functions exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;
            ----
            <?php

            namespace Humbug;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (\DateTimeImmutable $x): \Closure => $x;

            PHP,
    ),

    'Declaration of arrow functions with parameters and return types typed with exposed global classes in the global scope' => SpecWithConfig::create(
        exposeClasses: [
            'Foo',
            'Bar',
        ],
        spec: <<<'PHP'
            <?php

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;
            ----
            <?php

            namespace Humbug;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (\Humbug\Foo $x): \Humbug\Bar => $x;
            fn (\DateTimeImmutable $x): \Closure => $x;

            PHP,
    ),
];
