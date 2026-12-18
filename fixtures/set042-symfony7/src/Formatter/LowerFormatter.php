<?php

namespace App\Formatter;

final class LowerFormatter implements FormatterInterface
{
    public function format(string $value): string
    {
        return strtolower($value);
    }
}
