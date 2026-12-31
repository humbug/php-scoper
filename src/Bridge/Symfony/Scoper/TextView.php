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
use function Safe\preg_split;
use function str_repeat;
use function str_replace;
use function strlen;
use function substr;
use const PREG_SPLIT_DELIM_CAPTURE;

/**
 * A piece of a file with its escape sequences decoded.
 *
 * The value is made of segments: an escape sequence, or a text between two of
 * them. Segment n starts at $segmentStarts[n] in the decoded text, and at
 * $segmentOffsets[n] in the file.
 *
 * @internal
 */
final readonly class TextView
{
    public static function create(string $contents, int $start, int $end): self
    {
        return new self(
            substr($contents, $start, $end - $start),
            0,
            [0],
            [$start],
            1,
        );
    }

    /**
     * @param int       $start          the start of the value in the decoded text
     * @param list<int> $segmentStarts
     * @param list<int> $segmentOffsets
     * @param int       $backslashWidth the number of backslashes that write a backslash of the value in the file
     */
    private function __construct(
        public string $value,
        private int $start,
        private array $segmentStarts,
        private array $segmentOffsets,
        private int $backslashWidth,
    ) {
    }

    public function slice(int $start, int $end): self
    {
        return new self(
            substr($this->value, $start, $end - $start),
            $this->start + $start,
            $this->segmentStarts,
            $this->segmentOffsets,
            $this->backslashWidth,
        );
    }

    /**
     * @param string                  $escapePattern a regex with a single capturing group, around the escape sequence
     * @param callable(string):string $decodeEscape
     */
    public function decode(
        string $escapePattern,
        callable $decodeEscape,
        int $backslashWidthFactor = 1,
    ): self {
        /** @var list<string> $pieces */
        $pieces = preg_split($escapePattern, $this->value, flags: PREG_SPLIT_DELIM_CAPTURE);

        $value = '';
        $pieceStart = 0;
        $segmentStarts = [];
        $segmentOffsets = [];

        foreach ($pieces as $index => $piece) {
            $segmentStarts[] = strlen($value);
            $segmentOffsets[] = $this->getOffset($pieceStart);

            $value .= 1 === $index % 2 ? $decodeEscape($piece) : $piece;
            $pieceStart += strlen($piece);
        }

        return new self(
            $value,
            0,
            $segmentStarts,
            $segmentOffsets,
            $this->backslashWidth * $backslashWidthFactor,
        );
    }

    /**
     * @return int the offset in the file of a byte of the value
     */
    public function getOffset(int $index): int
    {
        $position = $this->start + $index;

        // False positive: starting at -1 finds the same segment, the first one
        // always starts before the position.
        // @infection-ignore DecrementInteger
        $low = 0;
        $high = count($this->segmentStarts) - 1;

        while ($low < $high) {
            // False positive: splitting the range elsewhere finds the same
            // segment, only in more steps.
            // @infection-ignore IncrementInteger
            $middle = $high - intdiv($high - $low, 2);

            if ($this->segmentStarts[$middle] <= $position) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        return $this->segmentOffsets[$low] + $position - $this->segmentStarts[$low];
    }

    public function encode(string $decoded): string
    {
        return str_replace(
            '\\',
            str_repeat('\\', $this->backslashWidth),
            $decoded,
        );
    }
}
