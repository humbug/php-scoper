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
        title: 'Arrow function in a namespace with use statements',
    ),

    'Declaration of arrow functions with parameters and return types typed with classes imported with use statements in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Foo;
        use X\Bar;
        use DateTimeImmutable;
        use Closure;

        fn ($x) => $x;
        fn (int $x) => $x;
        fn (int $x): int => $x;
        fn (Foo $x): Bar => $x;
        fn (DateTimeImmutable $x): Closure => $x;
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Foo;
        use Humbug\X\Bar;
        use DateTimeImmutable;
        use Closure;

        fn ($x) => $x;
        fn (int $x) => $x;
        fn (int $x): int => $x;
        fn (Foo $x): Bar => $x;
        fn (DateTimeImmutable $x): Closure => $x;

        PHP,

    'Declaration of arrow functions with parameters and return types typed with classes imported with use statements in a namespace with the global classes and functions exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use X\Foo;
            use X\Bar;
            use DateTimeImmutable;
            use Closure;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\X\Foo;
            use Humbug\X\Bar;
            use DateTimeImmutable;
            use Closure;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;

            PHP,
    ),

    'Declaration of arrow functions with parameters and return types typed with exposed namespaced classes imported with use statements in a namespace' => SpecWithConfig::create(
        exposeClasses: [
            'X\Foo',
            'X\Bar',
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use X\Foo;
            use X\Bar;
            use DateTimeImmutable;
            use Closure;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\X\Foo;
            use Humbug\X\Bar;
            use DateTimeImmutable;
            use Closure;

            fn ($x) => $x;
            fn (int $x) => $x;
            fn (int $x): int => $x;
            fn (Foo $x): Bar => $x;
            fn (DateTimeImmutable $x): Closure => $x;

            PHP,
    ),

    'Declaration of arrow functions using symbols in their body in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Foo;
        use function X\helper;
        use const X\LIMIT;

        $b = fn &(Foo ...$x): ?Foo => helper(strlen(LIMIT), new Bar(), \X\baz(), PHP_EOL);
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Foo;
        use function Humbug\X\helper;
        use const Humbug\X\LIMIT;

        $b = fn &(Foo ...$x): ?Foo => helper(strlen(LIMIT), new Bar(), \Humbug\X\baz(), PHP_EOL);

        PHP,
];
