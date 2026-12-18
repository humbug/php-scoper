<?php

namespace App\Service;

final class FrozenClock implements ClockInterface
{
    public static bool $constructed = false;

    public function __construct()
    {
        self::$constructed = true;
    }

    public function now(): string
    {
        return '2020-01-01';
    }
}
