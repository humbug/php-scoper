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
use function hexdec;
use function in_array;
use function max;
use function mb_chr;
use function min;
use function preg_match as native_preg_match;
use function str_starts_with;
use function strcspn;
use function strlen;
use function strpos;
use function strspn;
use function substr;
use function trim;

/**
 * Splits a YAML file into the texts that may hold a name: the comments and the
 * serialized objects are left out and the escape sequences of the quoted
 * scalars are decoded.
 *
 * @internal
 */
final class YamlLexer
{
    private const SINGLE_QUOTED_ESCAPE_PATTERN = "''";

    private const DOUBLE_QUOTED_ESCAPE_PATTERN = '\\\(?:x[0-9a-fA-F]{2}|u[0-9a-fA-F]{4}|U[0-9a-fA-F]{8}|\r?\n[ \t]*|.)';

    private const BLOCK_SCALAR_HEADER_PATTERN = '/\G[|>][1-9+-]{0,2}[ \t\r]*(?:#[^\n]*)?(?:\n|\z)/';

    private const WHITESPACES = [' ', "\t", "\r", "\n"];

    private const BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    private const PLAIN_SCALAR_STOP_CHARACTERS = " \t\r\n:,[]{}";

    /**
     * @var list<TextView>
     */
    private array $views = [];

    private int $position = 0;

    private int $textStart = 0;

    private int $flowDepth = 0;

    private int $lineIndent = 0;

    private bool $isAtLineStart = true;

    private bool $expectsNode = true;

    private bool $skipsNextScalar = false;

    private function __construct(
        private readonly string $contents,
        private readonly int $length,
        private readonly int $contentsStart,
    ) {
        $this->position = $contentsStart;
        $this->textStart = $contentsStart;
    }

    /**
     * @return Generator<TextView>
     */
    public static function lex(string $contents): Generator
    {
        $lexer = new self(
            $contents,
            strlen($contents),
            str_starts_with($contents, self::BYTE_ORDER_MARK) ? strlen(self::BYTE_ORDER_MARK) : 0,
        );

        yield from $lexer->lexContents();
    }

    /**
     * @return Generator<TextView>
     */
    private function lexContents(): Generator
    {
        while ($this->position < $this->length) {
            yield from $this->views;
            $this->views = [];

            if ($this->isAtLineStart) {
                $this->lexIndent();

                continue;
            }

            $char = $this->contents[$this->position];

            if ("\n" === $char) {
                ++$this->position;
                $this->isAtLineStart = true;
            } elseif (in_array($char, self::WHITESPACES, true)) {
                ++$this->position;
            } elseif ('#' === $char && $this->isAfterWhitespace()) {
                $this->lexComment();
            } elseif ($this->expectsNode) {
                $this->lexNodeStart($char);
            } else {
                $this->lexPlainScalar($char);
            }
        }

        $this->addText($this->length);

        yield from $this->views;
    }

    private function lexIndent(): void
    {
        $indent = strspn($this->contents, ' ', $this->position);

        $this->position += $indent;
        $this->isAtLineStart = false;

        if (0 === $this->flowDepth) {
            $this->lineIndent = $indent;
            $this->expectsNode = true;
        }
    }

    private function lexComment(): void
    {
        $this->addText($this->position);

        $this->position += strcspn($this->contents, "\n", $this->position);
        $this->textStart = $this->position;
    }

    private function lexNodeStart(string $char): void
    {
        if ("'" === $char) {
            $this->lexQuotedScalar(
                $this->findSingleQuotedScalarEnd(),
                self::SINGLE_QUOTED_ESCAPE_PATTERN,
                static fn () => "'",
                1,
            );
        } elseif ('"' === $char) {
            $this->lexQuotedScalar(
                $this->findDoubleQuotedScalarEnd(),
                self::DOUBLE_QUOTED_ESCAPE_PATTERN,
                self::decodeDoubleQuotedEscape(...),
                2,
            );
        } elseif ($this->isBlockScalarHeader()) {
            $this->lexBlockScalar();
        } elseif (in_array($char, ['-', '?', ':'], true) && $this->isFollowedByWhitespace()) {
            ++$this->position;
        } elseif (in_array($char, ['[', '{'], true)) {
            ++$this->flowDepth;
            ++$this->position;
            $this->skipsNextScalar = false;
        } elseif (in_array($char, ['!', '&'], true)) {
            $length = strcspn($this->contents, " \t\r\n,[]{}", $this->position);

            $this->skipsNextScalar = '!php/object' === substr($this->contents, $this->position, $length);
            $this->position += $length;
        } elseif ($this->skipsNextScalar && 0 === $this->flowDepth) {
            $this->skipLine();
        } else {
            $this->expectsNode = false;
        }
    }

    private function skipLine(): void
    {
        $this->addText($this->position);

        $this->position += strcspn($this->contents, "\n", $this->position);
        $this->textStart = $this->position;
        $this->skipsNextScalar = false;
    }

    private function lexPlainScalar(string $char): void
    {
        $this->position += max(1, strcspn($this->contents, self::PLAIN_SCALAR_STOP_CHARACTERS, $this->position));

        if (':' === $char && ($this->isAtWhitespace() || ($this->flowDepth > 0 && $this->isAtFlowIndicator()))) {
            $this->expectsNode = true;
        } elseif ($this->flowDepth > 0 && ',' === $char) {
            $this->expectsNode = true;
        } elseif ($this->flowDepth > 0 && in_array($char, [']', '}'], true)) {
            --$this->flowDepth;
        }
    }

    /**
     * @param callable(string):string $decodeEscape
     */
    private function lexQuotedScalar(
        int $end,
        string $escapePattern,
        callable $decodeEscape,
        int $backslashWidth,
    ): void {
        $this->addText($this->position);

        $start = $this->position + 1;

        if (!$this->skipsNextScalar) {
            $this->views[] = TextView::create($this->contents, $start, $end)
                ->decode(
                    $escapePattern,
                    $decodeEscape,
                    $backslashWidth,
                );
        }

        $this->skipsNextScalar = false;

        $this->position = min($end + 1, $this->length);
        $this->expectsNode = ':' === ($this->contents[$this->position] ?? null);

        if ($this->expectsNode) {
            ++$this->position;
        }

        $this->textStart = $this->position;
    }

    private function findSingleQuotedScalarEnd(): int
    {
        $end = $this->position + 1;

        while (false !== ($end = strpos($this->contents, "'", $end))) {
            if ("'" !== ($this->contents[$end + 1] ?? '')) {
                return $end;
            }

            $end += 2;
        }

        return $this->length;
    }

    private function findDoubleQuotedScalarEnd(): int
    {
        $end = $this->position + 1;

        while ($end < $this->length) {
            $end += strcspn($this->contents, '\"', $end);

            if ('"' === ($this->contents[$end] ?? null)) {
                return $end;
            }

            $end += 2;
        }

        return $this->length;
    }

    private function isBlockScalarHeader(): bool
    {
        return 1 === native_preg_match(self::BLOCK_SCALAR_HEADER_PATTERN, $this->contents, offset: $this->position);
    }

    private function lexBlockScalar(): void
    {
        $this->addText($this->position);

        $headerLength = strcspn($this->contents, "\n", $this->position);
        $hasIndentationIndicator = 1 === native_preg_match('/\G[|>][+-]?[1-9]/', $this->contents, offset: $this->position);
        $start = min($this->position + $headerLength + 1, $this->length);
        $end = $start;
        $minimumIndent = $hasIndentationIndicator ? $this->lineIndent + 1 : null;

        while ($end < $this->length) {
            $lineLength = strcspn($this->contents, "\n", $end);
            $line = substr($this->contents, $end, $lineLength);

            if ('' !== trim($line)) {
                $indent = strspn($line, ' ');
                $minimumIndent ??= max($indent, $this->lineIndent + 1);

                if ($indent < $minimumIndent) {
                    break;
                }
            }

            $end += $lineLength + 1;
        }

        $end = min($end, $this->length);

        if (!$this->skipsNextScalar) {
            $this->views[] = TextView::create($this->contents, $start, $end);
        }

        $this->skipsNextScalar = false;
        $this->position = $end;
        $this->textStart = $end;
        $this->isAtLineStart = true;
    }

    private function isAfterWhitespace(): bool
    {
        return $this->contentsStart === $this->position
            || in_array($this->contents[$this->position - 1], self::WHITESPACES, true);
    }

    private function isFollowedByWhitespace(): bool
    {
        $next = $this->contents[$this->position + 1] ?? null;

        return null === $next || in_array($next, self::WHITESPACES, true);
    }

    private function isAtWhitespace(): bool
    {
        $char = $this->contents[$this->position] ?? null;

        return null === $char || in_array($char, self::WHITESPACES, true);
    }

    private function isAtFlowIndicator(): bool
    {
        return in_array($this->contents[$this->position] ?? null, [',', '[', ']', '{', '}'], true);
    }

    private function addText(int $end): void
    {
        $this->views[] = TextView::create($this->contents, $this->textStart, $end);
    }

    private static function decodeDoubleQuotedEscape(string $escape): string
    {
        return match ($escape[1]) {
            '\\', '/' => $escape[1],
            'x', 'u', 'U' => (string) mb_chr((int) hexdec(substr($escape, 2)), 'UTF-8'),
            "\r", "\n" => '',
            default => ' ',
        };
    }
}
