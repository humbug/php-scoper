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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

use PhpToken;
use function array_key_last;
use function ksort;
use function preg_match;
use function strlen;
use function strtolower;
use function substr;
use const PREG_OFFSET_CAPTURE;
use const PREG_UNMATCHED_AS_NULL;
use const T_CLOSE_TAG;
use const T_INLINE_HTML;
use const T_OPEN_TAG;
use const T_OPEN_TAG_WITH_ECHO;

/**
 * Splits a Blade template into text and code regions the way the Blade
 * compiler reads it: verbatim blocks, `@php` blocks, comments, PHP tags,
 * component tags, echos, then directives. A construct which is not terminated
 * is text.
 *
 * @internal
 */
final class BladeLexer
{
    private const VERBATIM_REGEX = '/(?<!@)@verbatim(\s*)(.*?)@endverbatim/s';
    private const PHP_BLOCK_REGEX = '/(?<!@)(?<open>@php)(?<code>.*?)(?<close>@endphp)/s';
    private const COMMENT_REGEX = '/{{--(.*?)--}}/s';
    private const PHP_OPENING_TAG_REGEX = '/<\?(?:php(?=\s)|=)/i';
    private const COMPONENT_TAG_REGEX = <<<'REGEX'
        /
            <\s*x[-:][\w\-:.]*
            (?<attributes>
                (?:
                    \s+
                    (?:
                        @(?:class|style)(\( (?: (?>[^()]+) | (?-1) )* \))
                        |
                        \{\{\s*\$attributes(?:[^}]+?)?\s*\}\}
                        |
                        :\$\w+
                        |
                        [\w\-:.@%]+
                        (?:
                            =
                            (?:
                                "[^"]*"
                                |
                                '[^']*'
                                |
                                [^'"=<>]+
                            )
                        )?
                    )
                )*
                \s*
            )
            (?<![=\-])
            \/?>
        /x
        REGEX;
    private const BOUND_ATTRIBUTE_REGEX = '/(?<=\s):(?!:)[\w\-:.@]+=(?:"(?<doubleQuoted>[^"]+)"|\'(?<singleQuoted>[^\']+)\')/';
    private const ECHO_REGEX = '/(?<escape>@)?(?:{!!(?<raw>.+?)!!}|{{{(?<escaped>.+?)}}}|{{(?<regular>.+?)}})/s';
    private const DIRECTIVE_REGEX = '/\B@(?<name>@?\w+(?:::\w+)?)[ \t]*(?=\()/';

    /**
     * @var array<int, BladeSegment> Segments known so far, by offset in the template
     */
    private array $segments;

    private function __construct(
        private readonly string $template,
    ) {
        $this->segments = [];
    }

    /**
     * @return list<BladeSegment> Segments which, concatenated, give the template
     */
    public static function lex(string $template): array
    {
        $lexer = new self($template);

        $lexer->findRegions(self::VERBATIM_REGEX, $lexer->lexText(...));
        $lexer->findRegions(self::PHP_BLOCK_REGEX, $lexer->lexPhpBlock(...));
        $lexer->findRegions(self::COMMENT_REGEX, $lexer->lexText(...));
        $lexer->findRegions(self::PHP_OPENING_TAG_REGEX, $lexer->lexPhpTag(...));
        $lexer->findRegions(self::COMPONENT_TAG_REGEX, $lexer->lexComponentTag(...));
        $lexer->findRegions(self::ECHO_REGEX, $lexer->lexEcho(...));
        $lexer->findRegions(self::DIRECTIVE_REGEX, $lexer->lexDirective(...));

        return $lexer->getSegments();
    }

    /**
     * Looks for the regex in the parts of the template which are not yet part
     * of a segment.
     *
     * @param callable(array<string|int, array{string|null, int}>, int): int $lex Receives the match and the offset at which the unknown part ends, adds the segments and returns the offset at which they end; the match is skipped if that offset is not past its start
     */
    private function findRegions(string $regex, callable $lex): void
    {
        foreach ($this->getUnknownParts() as [$start, $end]) {
            $offset = $start;

            while (
                $offset < $end
                && 1 === preg_match($regex, $this->template, $matches, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $offset)
            ) {
                $matchStart = $matches[0][1];
                $matchEnd = $matchStart + strlen((string) $matches[0][0]);

                if ($matchStart >= $end) {
                    break;
                }

                $regionEnd = $matchEnd > $end ? $matchStart : $lex($matches, $end);

                $offset = $regionEnd > $matchStart ? $regionEnd : $matchStart + 1;
            }
        }
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexText(array $matches): int
    {
        return $this->addSegment(BladeSegmentType::Text, $matches[0][1], (string) $matches[0][0]);
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexPhpBlock(array $matches): int
    {
        $this->addSegment(BladeSegmentType::Text, $matches['open'][1], (string) $matches['open'][0]);
        $this->addSegment(BladeSegmentType::Php, $matches['code'][1], (string) $matches['code'][0]);

        return $this->addSegment(BladeSegmentType::Text, $matches['close'][1], (string) $matches['close'][0]);
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexPhpTag(array $matches, int $end): int
    {
        $start = $matches[0][1];
        $code = '';

        foreach (PhpToken::tokenize(substr($this->template, $start, $end - $start)) as $index => $token) {
            if ($token->is(T_INLINE_HTML)
                || (0 !== $index && $token->is([T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO]))
            ) {
                break;
            }

            $code .= $token->text;

            if ($token->is(T_CLOSE_TAG)) {
                break;
            }
        }

        return $this->addSegment(BladeSegmentType::TaggedPhp, $start, $code);
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexComponentTag(array $matches): int
    {
        [$attributes, $attributesStart] = $matches['attributes'];
        $offset = 0;

        while (1 === preg_match(self::BOUND_ATTRIBUTE_REGEX, (string) $attributes, $attributeMatches, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $offset)) {
            [$code, $codeStart] = null === $attributeMatches['doubleQuoted'][0]
                ? $attributeMatches['singleQuoted']
                : $attributeMatches['doubleQuoted'];

            $this->addSegment(BladeSegmentType::Php, $attributesStart + $codeStart, (string) $code);

            $offset = $attributeMatches[0][1] + strlen((string) $attributeMatches[0][0]);
        }

        return $matches[0][1] + strlen((string) $matches[0][0]);
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexEcho(array $matches): int
    {
        if (null !== $matches['escape'][0]) {
            return $this->lexText($matches);
        }

        [$code, $codeStart] = $matches['raw'][0] !== null
            ? $matches['raw']
            : ($matches['escaped'][0] !== null ? $matches['escaped'] : $matches['regular']);

        $this->addSegment(BladeSegmentType::Text, $matches[0][1], substr((string) $matches[0][0], 0, $codeStart - $matches[0][1]));
        $codeEnd = $this->addSegment(BladeSegmentType::Php, $codeStart, (string) $code);

        return $this->addSegment(
            BladeSegmentType::Text,
            $codeEnd,
            substr((string) $matches[0][0], $codeEnd - $matches[0][1]),
        );
    }

    /**
     * @param array<string|int, array{string|null, int}> $matches
     */
    private function lexDirective(array $matches, int $end): int
    {
        $name = (string) $matches['name'][0];
        $argumentsStart = $matches[0][1] + strlen((string) $matches[0][0]);
        $arguments = self::findParenthesizedCode($this->template, $argumentsStart, $end);

        if (null === $arguments) {
            return $matches[0][1];
        }

        $this->addSegment(BladeSegmentType::Text, $matches[0][1], (string) $matches[0][0]);

        return $this->addSegment(
            match (true) {
                '@' === $name[0] => BladeSegmentType::Text,
                'use' === strtolower($name) => BladeSegmentType::UseArguments,
                default => BladeSegmentType::Php,
            },
            $argumentsStart,
            $arguments,
        );
    }

    /**
     * @return string|null The code from the opening parenthesis at the offset to its closing parenthesis, both included
     */
    private static function findParenthesizedCode(string $template, int $start, int $end): ?string
    {
        $depth = 0;
        $quote = null;

        for ($offset = $start; $offset < $end; ++$offset) {
            $character = $template[$offset];

            if (null !== $quote) {
                if ('\\' === $character) {
                    ++$offset;
                } elseif ($quote === $character) {
                    $quote = null;
                }

                continue;
            }

            if ('"' === $character || "'" === $character) {
                $quote = $character;
            } elseif ('(' === $character) {
                ++$depth;
            } elseif (')' === $character && 0 === --$depth) {
                return substr($template, $start, $offset - $start + 1);
            }
        }

        return null;
    }

    /**
     * @return int The offset at which the segment ends
     */
    private function addSegment(BladeSegmentType $type, int $offset, string $contents): int
    {
        if ('' !== $contents) {
            $this->segments[$offset] = new BladeSegment($type, $contents);
        }

        return $offset + strlen($contents);
    }

    /**
     * @return list<array{int, int}> Start and end offsets
     */
    private function getUnknownParts(): array
    {
        ksort($this->segments);

        $parts = [];
        $offset = 0;

        foreach ($this->segments as $segmentOffset => $segment) {
            if ($segmentOffset > $offset) {
                $parts[] = [$offset, $segmentOffset];
            }

            $offset = $segmentOffset + strlen($segment->contents);
        }

        if ($offset < strlen($this->template)) {
            $parts[] = [$offset, strlen($this->template)];
        }

        return $parts;
    }

    /**
     * @return list<BladeSegment>
     */
    private function getSegments(): array
    {
        $segments = [];

        foreach ($this->getUnknownParts() as [$start, $end]) {
            $this->addSegment(BladeSegmentType::Text, $start, substr($this->template, $start, $end - $start));
        }

        ksort($this->segments);

        foreach ($this->segments as $segment) {
            $lastIndex = array_key_last($segments);

            if (null !== $lastIndex
                && BladeSegmentType::Text === $segment->type
                && BladeSegmentType::Text === $segments[$lastIndex]->type
            ) {
                $segments[$lastIndex] = new BladeSegment(
                    BladeSegmentType::Text,
                    $segments[$lastIndex]->contents.$segment->contents,
                );

                continue;
            }

            $segments[] = $segment;
        }

        return $segments;
    }
}
