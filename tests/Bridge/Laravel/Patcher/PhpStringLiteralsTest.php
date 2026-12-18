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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\Bridge\Laravel\Quoting;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use function strtoupper;

/**
 * @internal
 */
#[CoversClass(PhpStringLiterals::class)]
final class PhpStringLiteralsTest extends TestCase
{
    public function test_it_maps_the_string_literals_of_a_file(): void
    {
        $contents = <<<'PHP'
            <?php

            // 'comment'
            $single = 'single';
            $double = "double";
            $interpolated = "before {$single} after";
            $heredoc = <<<EOT
            heredoc $single
            EOT;
            $nowdoc = <<<'EOT'
            nowdoc
            EOT;
            ?>
            'inline HTML'

            PHP;

        $literals = [];

        $actual = PhpStringLiterals::map(
            $contents,
            static function (string $literal, Quoting $quoting) use (&$literals): string {
                $literals[] = [$literal, $quoting];

                return $literal;
            },
        );

        self::assertSame($contents, $actual);
        self::assertSame(
            [
                ["'single'", Quoting::SingleQuoted],
                ['"double"', Quoting::Interpolated],
                ['before ', Quoting::Interpolated],
                [' after', Quoting::Interpolated],
                ['heredoc ', Quoting::Interpolated],
                ["\n", Quoting::Interpolated],
                ["nowdoc\n", Quoting::Raw],
            ],
            $literals,
        );
    }

    public function test_it_replaces_the_string_literals_of_a_file(): void
    {
        $contents = <<<'PHP'
            <?php

            $strings = ['first', "second $variable"];

            PHP;

        $expected = <<<'PHP'
            <?php

            $strings = ['FIRST', "SECOND $variable"];

            PHP;

        $actual = PhpStringLiterals::map(
            $contents,
            static fn (string $literal): string => strtoupper($literal),
        );

        self::assertSame($expected, $actual);
    }
}
