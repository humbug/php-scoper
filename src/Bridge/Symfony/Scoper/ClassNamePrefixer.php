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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use Generator;
use Humbug\PhpScoper\PhpParser\NamePrefix;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function implode;
use function ksort;
use function preg_match as native_preg_match;
use function str_contains;
use function strlen;
use function substr;
use const PREG_OFFSET_CAPTURE;

/**
 * Prefixes the namespaced class-like names, the namespaced function names and
 * the namespaces (a name ending with a backslash) found in the text of a
 * file. A name is decided on like a class name in a PHP string, see
 * StringScalarPrefixer.
 *
 * A quoted string inside a text is also read as a string of the Symfony
 * expression language, in which a backslash is escaped.
 *
 * A name in a Windows path (from a drive letter to the end of the line) or
 * followed by a file extension is left as is.
 *
 * @internal
 */
final readonly class ClassNamePrefixer
{
    private const NAME_PATTERN = <<<'REGEX'
        /
            (?<path>(?<![^\s'"`=>,\[{(])[A-Za-z]:[\\\/][^\n]*+)
            | (?:
                (?<![^\s'"`@?!>~(\[{,=;|<&])\\
                | (?<![^\s'"`@?!>~(\[{,:=;|<%.&])
            )
            (?=[\p{L}\p{M}\p{N}_]*+\\)
            (?>
                (?<name>[\p{L}_][\p{L}\p{M}\p{N}_]*+(?:\\[\p{L}_][\p{L}\p{M}\p{N}_]*+)*+)
                (?<trailingBackslash>\\?)
            )
            (?:
                (?<=\\)
                (?=\z|[\s:,\]})<>;|=%])
                | (?<!\\)
                (?=
                    \z
                    | [\s'"`:,\]})<>;|=%\[&(\#]
                    | ->
                    | \.(?!(?:php\d?|phtml|inc|phar|ya?ml|xml|xlf|xliff|json|twig|txt|md|html?|dist|neon|ini|lock|log|csv|sql|sh)(?![\p{L}\p{M}\p{N}_]))
                )
            )
        /x
        REGEX;

    private const EXPRESSION_STRING_PATTERN = <<<'REGEX'
        /
            (?<quote>['"])
            (?<value>(?:(?!\k<quote>)[^\\]|\\.)*+)
            \k<quote>
        /sx
        REGEX;

    private const EXPRESSION_STRING_ESCAPE_PATTERN = '\\\.';

    public function __construct(
        private string $prefix,
        private SymbolReflector $symbolReflector,
    ) {
    }

    /**
     * @param iterable<TextView> $views
     */
    public function prefix(string $contents, iterable $views): string
    {
        $insertions = [];

        foreach ($views as $view) {
            $this->collectInsertions($view, $insertions);
        }

        if ([] === $insertions) {
            return $contents;
        }

        ksort($insertions);

        $parts = [];
        $position = 0;

        foreach ($insertions as $offset => $insertion) {
            $parts[] = substr($contents, $position, $offset - $position);
            $parts[] = $insertion;
            $position = $offset;
        }

        $parts[] = substr($contents, $position);

        return implode('', $parts);
    }

    /**
     * @param array<int, string> $insertions
     */
    private function collectInsertions(TextView $view, array &$insertions): void
    {
        if (!str_contains($view->value, '\\')) {
            return;
        }

        foreach (self::matchAll(self::NAME_PATTERN, $view->value) as $match) {
            if (!isset($match['name'])) {
                continue;
            }

            [$name, $nameOffset] = $match['name'];

            $isNamespace = '' !== $match['trailingBackslash'][0];

            if ($this->shouldPrefix($name, $isNamespace)) {
                $insertions[$view->getOffset($nameOffset)] = $view->encode($this->prefix.'\\');
            }
        }

        if (str_contains($view->value, '\\\\')) {
            $this->collectExpressionStringInsertions($view, $insertions);
        }
    }

    /**
     * @param array<int, string> $insertions
     */
    private function collectExpressionStringInsertions(TextView $view, array &$insertions): void
    {
        foreach (self::matchAll(self::EXPRESSION_STRING_PATTERN, $view->value) as $string) {
            [$value, $offset] = $string['value'];

            $this->collectInsertions(
                $view->slice($offset, $offset + strlen($value))->decode(
                    self::EXPRESSION_STRING_ESCAPE_PATTERN,
                    self::decodeExpressionStringEscape(...),
                    2,
                ),
                $insertions,
            );
        }
    }

    /**
     * @return Generator<array<array{string, int}>>
     */
    private static function matchAll(string $pattern, string $subject): Generator
    {
        if (1 === native_preg_match('//u', $subject)) {
            $pattern .= 'u';
        }

        $offset = 0;

        while (1 === native_preg_match($pattern, $subject, $match, PREG_OFFSET_CAPTURE, $offset)) {
            yield $match;

            $offset = $match[0][1] + strlen($match[0][0]);
        }
    }

    private static function decodeExpressionStringEscape(string $escape): string
    {
        return match ($escape[1]) {
            '\\', "'", '"' => $escape[1],
            'n', 't', 'r' => ' ',
            default => "\0",
        };
    }

    private function shouldPrefix(string $name, bool $isNamespace): bool
    {
        if (NamePrefix::isPrefixed($name, $this->prefix)) {
            return false;
        }

        if ($isNamespace) {
            return !$this->symbolReflector->isExcludedNamespace($name);
        }

        return !$this->symbolReflector->isClassExcluded($name)
            && !$this->symbolReflector->isFunctionExcluded($name)
            && !$this->symbolReflector->isConstantInternal($name)
            && !$this->symbolReflector->isConstantExposedOrExcludedByName($name);
    }
}
