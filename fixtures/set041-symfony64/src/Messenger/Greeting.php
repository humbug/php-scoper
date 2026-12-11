<?php

namespace App\Messenger;

final class Greeting
{
    public function __construct(
        public readonly string $name,
    ) {
    }
}
