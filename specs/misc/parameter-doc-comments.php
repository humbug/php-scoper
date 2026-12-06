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

// Scoping must keep these comments: since PHP 8.6, code can read them with
// ReflectionParameter::getDocComment().
// https://wiki.php.net/rfc/parameter-doccomments
return [
    'meta' => new Meta(
        title: 'Parameter doc comments (PHP 8.6)',
    ),

    'Doc comments on function and promoted constructor parameters' => <<<'PHP'
        <?php

        namespace Acme;

        function greet(
            /** @param Name $name the name to greet */
            Name $name,
            /** The greeting. */
            string $greeting = 'Hello',
        ): string {
            return $greeting.$name;
        }

        final class Foo
        {
            public function __construct(
                /** The bar. */
                public readonly Bar $bar,
            ) {}
        }

        $f = function (/** The value. */ $value) {};
        $g = fn (/** The value. */ $value) => $value;

        ----
        <?php

        namespace Humbug\Acme;

        function greet(
            /** @param Name $name the name to greet */
            Name $name,
            /** The greeting. */
            string $greeting = 'Hello'
        ): string
        {
            return $greeting . $name;
        }
        final class Foo
        {
            public function __construct(
                /** The bar. */
                public readonly Bar $bar
            )
            {
            }
        }
        $f = function (
            /** The value. */
            $value
        ) {
        };
        $g = fn(
            /** The value. */
            $value
        ) => $value;

        PHP,
];
