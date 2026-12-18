<?php

namespace App\Services;

class Memoizer
{
    public function __construct(private string $value)
    {
    }

    public function value(): string
    {
        return once(fn () => $this->value);
    }

    public function other(): string
    {
        return once(fn () => 'other '.$this->value);
    }
}
