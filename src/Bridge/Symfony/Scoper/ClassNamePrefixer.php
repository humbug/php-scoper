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

use Humbug\PhpScoper\PhpParser\NamePrefix;
use Humbug\PhpScoper\PhpParser\NodeVisitor\StringScalarPrefixer;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function implode;
use function ksort;
use function preg_match as native_preg_match;
use function str_contains;
use function strlen;
use function substr;
use const PREG_OFFSET_CAPTURE;

/**
 * Prefixes the namespaced names and the namespaces found in the texts of a
 * file, and in the strings of the Symfony expression language they contain.
 *
 * @see StringScalarPrefixer
 *
 * @internal
 */
final readonly class ClassNamePrefixer
{
    private const NAME_PATTERN = <<<'REGEX'
        /
            (?:
                (?<![^\s'"`@?!>~(\[{,=;|<&])\\                              # leading backslash, at the start of a word
                | (?<![^\s'"`@?!>~(\[{,:=;|<%.&])                           # no leading backslash, also after : % or .
            )
            (?=[\p{L}\p{N}_]*+\\)                                           # at least one separator
            (?>
                (?<name>
                    [\p{L}_][\p{L}\p{N}_]*+                                 # first part of the name
                    (?:
                        \\                                                  # separator
                        [\p{L}_][\p{L}\p{N}_]*+                             # next part of the name
                    )*+
                )
                (?<trailingBackslash>\\?)                                   # present for a namespace
            )
            (?:
                (?<=\\)(?=\z|[\s:,\]})<>;|=%*])                             # what may follow a namespace
                | (?<!\\)(?=\z|[\s'"`:.,\]})<>;|=%*\[&(\#\-])               # what may follow any other name
            )
        /xu
        REGEX;

    private const EXPRESSION_STRING_PATTERN = <<<'REGEX'
        /
            (?<![\p{L}\p{N}_])          # not an apostrophe, e.g. in "it's"
            (?<quote>['"])              # opening quote
            (?<value>
                (?:
                    [^\\'"]++           # text
                    | (?!\k<quote>)['"] # the other quote
                    | \\.               # escape sequence
                )*+
            )
            \k<quote>                   # closing quote
        /sxu
        REGEX;

    private const EXPRESSION_STRING_ESCAPE_PATTERN = '/(\\\.)/su';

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
        if (1 !== native_preg_match('//u', $contents)) {
            return $contents;
        }

        $insertions = [];

        foreach ($views as $view) {
            foreach ($this->findInsertions($view) as $offset => $insertion) {
                $insertions[$offset] = $insertion;
            }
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
     * @return iterable<int, string> the texts to insert by their offset in the file
     */
    private function findInsertions(TextView $view): iterable
    {
        foreach (self::matchAll(self::NAME_PATTERN, $view->value) as $match) {
            [$name, $nameOffset] = $match['name'];

            $isNamespace = '' !== $match['trailingBackslash'][0];

            if ($this->shouldPrefix($name, $isNamespace)) {
                yield $view->getOffset($nameOffset) => $view->encode($this->prefix.'\\');
            }
        }

        if (str_contains($view->value, '\\\\')) {
            yield from $this->findExpressionStringInsertions($view);
        }
    }

    /**
     * @return iterable<int, string> the texts to insert by their offset in the file
     */
    private function findExpressionStringInsertions(TextView $view): iterable
    {
        foreach (self::matchAll(self::EXPRESSION_STRING_PATTERN, $view->value) as $match) {
            [$string, $stringOffset] = $match['value'];

            yield from $this->findInsertions(
                $view->slice($stringOffset, $stringOffset + strlen($string))->decode(
                    self::EXPRESSION_STRING_ESCAPE_PATTERN,
                    self::decodeExpressionStringEscape(...),
                    2,
                ),
            );
        }
    }

    /**
     * @return iterable<array<array{string, int}>>
     */
    private static function matchAll(string $pattern, string $subject): iterable
    {
        $offset = 0;

        while (1 === native_preg_match($pattern, $subject, $match, PREG_OFFSET_CAPTURE, $offset)) {
            yield $match;

            [$matchedText, $matchOffset] = $match[0];
            $offset = $matchOffset + strlen($matchedText);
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
