<?php

namespace App\Service;

class HeavyService
{
    public static bool $constructed = false;

    private string $result;

    public function __construct()
    {
        self::$constructed = true;
        $this->result = 'heavy result';
    }

    public function compute(): string
    {
        return $this->result;
    }
}
