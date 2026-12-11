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

use function count;
use function intdiv;
use function preg_match as native_preg_match;
use function Safe\preg_split;
use function str_repeat;
use function str_replace;
use function strlen;
use function substr;
use const PREG_SPLIT_DELIM_CAPTURE;
use const PREG_SPLIT_OFFSET_CAPTURE;

/**
 * A piece of a file with its escape sequences decoded. It maps an offset in
 * the decoded value to its offset in the file, an escape sequence being mapped
 * to its start, and writes a backslash of the decoded value as
 * $backslashWidth backslashes in the file.
 *
 * A text that is not valid UTF-8 is read byte by byte.
 *
 * @internal
 */
final readonly class TextView
{
    /**
     * @param list<array{int, int}> $segments the offset in the value and the offset in the parent value of each piece copied from the parent value
     */
    private function __construct(
        public string $value,
        private ?self $parent,
        private array $segments,
        private int $backslashWidth,
    ) {
    }

    public static function create(string $contents, int $start, int $end): self
    {
        return new self(
            substr($contents, $start, $end - $start),
            null,
            [[0, $start]],
            1,
        );
    }

    public function slice(int $start, int $end): self
    {
        return new self(
            substr($this->value, $start, $end - $start),
            $this,
            [[0, $start]],
            $this->backslashWidth,
        );
    }

    /**
     * @param string                  $escapePattern a regex without delimiters nor capturing groups
     * @param callable(string):string $decodeEscape
     */
    public function decode(
        string $escapePattern,
        callable $decodeEscape,
        int $backslashWidthFactor = 1,
    ): self {
        $pattern = '/('.$escapePattern.')/s';

        if (1 === native_preg_match('//u', $this->value)) {
            $pattern .= 'u';
        }

        /** @var list<array{string, int}> $pieces */
        $pieces = preg_split($pattern, $this->value, flags: PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE);

        $value = '';
        $segments = [];

        foreach ($pieces as $index => [$piece, $pieceOffset]) {
            $segments[] = [strlen($value), $pieceOffset];
            $value .= 1 === $index % 2 ? $decodeEscape($piece) : $piece;
        }

        return new self(
            $value,
            $this,
            $segments,
            $this->backslashWidth * $backslashWidthFactor,
        );
    }

    public function getOffset(int $index): int
    {
        $offset = $this->getParentOffset($index);

        return $this->parent?->getOffset($offset) ?? $offset;
    }

    public function encode(string $decoded): string
    {
        return str_replace(
            '\\',
            str_repeat('\\', $this->backslashWidth),
            $decoded,
        );
    }

    private function getParentOffset(int $index): int
    {
        $low = 0;
        $high = count($this->segments) - 1;

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($this->segments[$middle][0] <= $index) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        [$valueOffset, $parentOffset] = $this->segments[$low];

        return $parentOffset + $index - $valueOffset;
    }
}
