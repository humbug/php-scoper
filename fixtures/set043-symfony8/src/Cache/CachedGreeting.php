<?php

namespace App\Cache;

final class CachedGreeting
{
    public function __construct(
        private readonly string $greeting,
    ) {
    }

    public function getGreeting(): string
    {
        return $this->greeting;
    }
}
