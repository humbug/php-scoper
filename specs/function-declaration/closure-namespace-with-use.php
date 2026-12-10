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
        title: 'Closure in a namespace with use statements',
    ),

    'Declaration of closures with parameters and return types typed with classes imported with use statements in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Foo;
        use X\Bar;
        use DateTimeImmutable;
        use Closure;

        function ($x) { return $x; };
        function (int $x) { return $x; };
        function (int $x): int { return $x; };
        function (Foo $x): Bar { return $x; };
        function (DateTimeImmutable $x): Closure { return $x; };

        static function ($x) { return $x; };
        static function (int $x) { return $x; };
        static function (int $x): int { return $x; };
        static function (Foo $x): Bar { return $x; };
        static function (DateTimeImmutable $x): Closure { return $x; };
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Foo;
        use Humbug\X\Bar;
        use DateTimeImmutable;
        use Closure;

        function ($x) { return $x; };
        function (int $x) { return $x; };
        function (int $x): int { return $x; };
        function (Foo $x): Bar { return $x; };
        function (DateTimeImmutable $x): Closure { return $x; };

        static function ($x) { return $x; };
        static function (int $x) { return $x; };
        static function (int $x): int { return $x; };
        static function (Foo $x): Bar { return $x; };
        static function (DateTimeImmutable $x): Closure { return $x; };

        PHP,

    'Declaration of closures with parameters and return types typed with classes imported with use statements in a namespace with the global classes and functions exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use X\Foo;
            use X\Bar;
            use DateTimeImmutable;
            use Closure;

            function ($x) { return $x; };
            function (int $x) { return $x; };
            function (int $x): int { return $x; };
            function (Foo $x): Bar { return $x; };
            function (DateTimeImmutable $x): Closure { return $x; };

            static function ($x) { return $x; };
            static function (int $x) { return $x; };
            static function (int $x): int { return $x; };
            static function (Foo $x): Bar { return $x; };
            static function (DateTimeImmutable $x): Closure { return $x; };
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\X\Foo;
            use Humbug\X\Bar;
            use DateTimeImmutable;
            use Closure;

            function ($x) { return $x; };
            function (int $x) { return $x; };
            function (int $x): int { return $x; };
            function (Foo $x): Bar { return $x; };
            function (DateTimeImmutable $x): Closure { return $x; };

            static function ($x) { return $x; };
            static function (int $x) { return $x; };
            static function (int $x): int { return $x; };
            static function (Foo $x): Bar { return $x; };
            static function (DateTimeImmutable $x): Closure { return $x; };

            PHP,
    ),

    'Declaration of closures with parameters and return types typed with exposed namespaced classes imported with use statements in a namespace' => SpecWithConfig::create(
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

            function ($x) { return $x; };
            function (int $x) { return $x; };
            function (int $x): int { return $x; };
            function (Foo $x): Bar { return $x; };
            function (DateTimeImmutable $x): Closure { return $x; };

            static function ($x) { return $x; };
            static function (int $x) { return $x; };
            static function (int $x): int { return $x; };
            static function (Foo $x): Bar { return $x; };
            static function (DateTimeImmutable $x): Closure { return $x; };
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\X\Foo;
            use Humbug\X\Bar;
            use DateTimeImmutable;
            use Closure;

            function ($x) { return $x; };
            function (int $x) { return $x; };
            function (int $x): int { return $x; };
            function (Foo $x): Bar { return $x; };
            function (DateTimeImmutable $x): Closure { return $x; };

            static function ($x) { return $x; };
            static function (int $x) { return $x; };
            static function (int $x): int { return $x; };
            static function (Foo $x): Bar { return $x; };
            static function (DateTimeImmutable $x): Closure { return $x; };

            PHP,
    ),

    'Declaration of closures using symbols in their body in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Foo;
        use function X\helper;
        use const X\LIMIT;

        $a = function (Foo $x) use ($y, &$z): Foo { return helper(strlen(LIMIT), new Bar(), \X\baz(), PHP_EOL); };
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Foo;
        use function Humbug\X\helper;
        use const Humbug\X\LIMIT;

        $a = function (Foo $x) use ($y, &$z): Foo { return helper(strlen(LIMIT), new Bar(), \Humbug\X\baz(), PHP_EOL); };

        PHP,
];
