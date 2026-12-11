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
use Humbug\PhpScoper\NotInstantiable;
use PhpToken;
use function str_contains;
use function str_starts_with;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_ENCAPSED_AND_WHITESPACE;
use const T_END_HEREDOC;
use const T_START_HEREDOC;

/**
 * The string literals of a PHP file: quoted strings, heredocs and nowdocs,
 * including the literal parts of the interpolated ones.
 *
 * @internal
 */
final class PhpStringLiterals
{
    use NotInstantiable;

    /**
     * @param callable(string, Quoting): string $map Receives the text of a literal as written in the file, quotes included
     */
    public static function map(string $contents, callable $map): string
    {
        $mappedContents = '';
        $heredocQuoting = null;

        foreach (PhpToken::tokenize($contents) as $token) {
            if ($token->is(T_START_HEREDOC)) {
                $heredocQuoting = str_contains($token->text, "'")
                    ? Quoting::Raw
                    : Quoting::Interpolated;
            } elseif ($token->is(T_END_HEREDOC)) {
                $heredocQuoting = null;
            }

            $mappedContents .= match (true) {
                $token->is(T_ENCAPSED_AND_WHITESPACE) => $map(
                    $token->text,
                    $heredocQuoting ?? Quoting::Interpolated,
                ),
                $token->is(T_CONSTANT_ENCAPSED_STRING) => $map(
                    $token->text,
                    str_starts_with($token->text, "'")
                        ? Quoting::SingleQuoted
                        : Quoting::Interpolated,
                ),
                default => $token->text,
            };
        }

        return $mappedContents;
    }
}
