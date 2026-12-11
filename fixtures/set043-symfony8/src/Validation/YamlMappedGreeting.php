<?php

namespace App\Validation;

final class YamlMappedGreeting
{
    public function __construct(
        public readonly string $name,
    ) {
    }
}
