<?php

namespace App\Greeter;

final class GreeterRegistry
{
    /**
     * @param iterable<GreeterInterface> $greeters
     */
    public function __construct(
        private readonly iterable $greeters,
    ) {
    }

    /**
     * @return list<string>
     */
    public function greetAll(string $name): array
    {
        $greetings = [];

        foreach ($this->greeters as $greeter) {
            $greetings[] = $greeter->greet($name);
        }

        return $greetings;
    }
}
