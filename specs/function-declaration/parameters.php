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
        title: 'Attributes and new expressions in parameters',
    ),

    'Declaration of parameters with attributes and new expressions in the global scope' => <<<'PHP'
        <?php

        function f(
            #[\X\Attr] #[Attr] \X\Dep $d = new \X\Dep(\X\Status::A),
            Dep $e = new Dep(),
            #[\SensitiveParameter] ?object $secret = null,
        ) {}

        $g = #[\X\Attr] fn (#[Attr] $x) => $x;
        $h = #[Attr] static function (#[\X\Attr] $y) {};

        ----
        <?php

        namespace Humbug;

        function f(
            #[\Humbug\X\Attr] #[Attr] \Humbug\X\Dep $d = new \Humbug\X\Dep(\Humbug\X\Status::A),
            Dep $e = new Dep(),
            #[\SensitiveParameter] ?object $secret = null,
        ) {}
        $g = #[\Humbug\X\Attr] fn (#[Attr] $x) => $x;
        $h = #[Attr] static function (#[\Humbug\X\Attr] $y) {};

        PHP,

    'Declaration of parameters with attributes and new expressions in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Attr;
        use X\Dep;
        use X\Status;

        final class Foo
        {
            public function __construct(
                #[Attr] private Dep $dep = new Dep(Status::Active),
                #[\SensitiveParameter] string $secret = '',
                #[\X\Other] ?Local $local = new Local(),
            ) {}
        }

        $g = #[Attr] fn (#[Attr] $x) => $x;
        $h = #[Attr] static function (#[\SensitiveParameter] object $y) {};

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Attr;
        use Humbug\X\Dep;
        use Humbug\X\Status;

        final class Foo
        {
            public function __construct(
                #[Attr] private Dep $dep = new Dep(Status::Active),
                #[\SensitiveParameter] string $secret = '',
                #[\Humbug\X\Other] ?Local $local = new Local(),
            ) {}
        }

        $g = #[Attr] fn (#[Attr] $x) => $x;
        $h = #[Attr] static function (#[\SensitiveParameter] object $y) {};

        PHP,
];
