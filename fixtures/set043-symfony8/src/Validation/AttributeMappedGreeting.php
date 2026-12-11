<?php

namespace App\Validation;

use Symfony\Component\Validator\Constraints as Assert;

final class AttributeMappedGreeting
{
    public function __construct(
        #[Assert\NotBlank]
        public readonly string $name,
    ) {
    }
}
