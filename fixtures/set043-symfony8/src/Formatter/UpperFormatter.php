<?php

namespace App\Formatter;

final class UpperFormatter implements FormatterInterface
{
    public function format(string $value): string
    {
        return strtoupper($value);
    }
}
