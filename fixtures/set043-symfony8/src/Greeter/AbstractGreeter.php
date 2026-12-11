<?php

namespace App\Greeter;

abstract class AbstractGreeter implements GreeterInterface
{
    private string $greeting = '';

    public function setGreeting(string $greeting): void
    {
        $this->greeting = $greeting;
    }

    public function greet(string $name): string
    {
        return sprintf('%s %s (%s)', $this->greeting, $name, $this->getSource());
    }

    abstract protected function getSource(): string;
}
