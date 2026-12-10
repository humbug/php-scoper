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

// https://wiki.php.net/rfc/pipe-operator-v3
return [
    'meta' => new Meta(
        title: 'Pipe operator (PHP 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Pipe in the global scope' => <<<'PHP'
        <?php

        $a = $input
            |> trim(...)
            |> slugify(...)
            |> \X\truncate(...)
            |> Str::lower(...)
            |> (fn (string $v): string => Str::pad($v));

        ----
        <?php

        namespace Humbug;

        $a = $input
            |> \trim(...)
            |> slugify(...)
            |> \Humbug\X\truncate(...)
            |> Str::lower(...)
            |> (fn (string $v): string => Str::pad($v));

        PHP,

    'Pipe in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Str;
        use function X\slugify;

        $a = $input
            |> trim(...)
            |> \strtoupper(...)
            |> slugify(...)
            |> \X\truncate(...)
            |> Str::lower(...)
            |> (fn (string $v): string => Str::pad($v))
            |> normalize(?, 'x');

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Str;
        use function Humbug\X\slugify;

        $a = $input
            |> trim(...)
            |> \strtoupper(...)
            |> slugify(...)
            |> \Humbug\X\truncate(...)
            |> Str::lower(...)
            |> (fn (string $v): string => Str::pad($v))
            |> normalize(?, 'x');

        PHP,

    'Pipe into a FQ exposed function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\slugify'],
        expectedRecordedFunctions: [
            ['Acme\slugify', 'Humbug\Acme\slugify'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $a = $input |> \Acme\slugify(...);

            ----
            <?php

            namespace Humbug\Acme;

            $a = $input |> \Humbug\Acme\slugify(...);

            PHP,
    ),

    'Pipe into an exposed function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\slugify'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            $a = $input |> slugify(...);
            ----
            <?php

            namespace Humbug\Acme;

            $a = $input |> slugify(...);

            PHP,
    ),
];
