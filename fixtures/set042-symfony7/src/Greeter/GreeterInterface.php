<?php

namespace App\Greeter;

interface GreeterInterface
{
    public function greet(string $name): string;
}
