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

namespace Humbug\PhpScoper\Bridge\Laravel;

use Humbug\PhpScoper\NotInstantiable;
use function explode;
use function ltrim;
use function preg_match;
use function preg_replace;
use function str_contains;
use function strlen;
use function strspn;
use function substr;
use function trim;

/**
 * Prefixes a name written in a string literal with the escaping of that
 * literal, e.g. `\Illuminate\\Support\\Arr` in a double-quoted string gives
 * `\Humbug\\Illuminate\\Support\\Arr`.
 *
 * @internal
 */
final class QuotedName
{
    use NotInstantiable;

    /**
     * Matches a name with at least one namespace separator.
     */
    public const QUALIFIED_NAME_REGEX = '\\\{0,2}[A-Za-z_]\w*(?:\\\{1,2}[A-Za-z_]\w*)+';

    private const ESCAPE_SEQUENCE_FIRST_CHARACTERS = 'nrtvefxu01234567';

    public static function resolve(string $name): string
    {
        return trim(
            (string) preg_replace('/\\\+/', '\\', $name),
            '\\',
        );
    }

    /**
     * @param bool $fullyQualify Whether to add the leading namespace separator the name lacks
     */
    public static function prefix(
        string $name,
        string $prefix,
        Quoting $quoting,
        bool $fullyQualify,
    ): string {
        $leadingSeparatorLength = strspn($name, '\\');
        $relativeName = substr($name, $leadingSeparatorLength);
        $separatorLength = 1 === preg_match('/\\\+/', $relativeName, $matches)
            ? strlen($matches[0])
            : 1;

        $prefixedName = 0 === $leadingSeparatorLength && !$fullyQualify
            ? ''
            : self::createSeparator(
                0 === $leadingSeparatorLength ? $separatorLength : $leadingSeparatorLength,
                $prefix,
                $quoting,
            );

        $prefixSegments = explode('\\', trim($prefix, '\\'));

        foreach ($prefixSegments as $index => $segment) {
            $prefixedName .= $segment.self::createSeparator(
                $separatorLength,
                $prefixSegments[$index + 1] ?? $relativeName,
                $quoting,
            );
        }

        return $prefixedName.$relativeName;
    }

    private static function createSeparator(
        int $length,
        string $followingText,
        Quoting $quoting,
    ): string {
        if (Quoting::Raw === $quoting) {
            return '\\';
        }

        if (1 !== $length) {
            return '\\\\';
        }

        return Quoting::Interpolated === $quoting
            && str_contains(self::ESCAPE_SEQUENCE_FIRST_CHARACTERS, ltrim($followingText, '\\')[0] ?? ' ')
            ? '\\\\'
            : '\\';
    }
}
