<?php

namespace App\Greeter;

final class PhpGreeter extends AbstractGreeter
{
    protected function getSource(): string
    {
        return 'php';
    }
}
