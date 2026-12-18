<?php

namespace App\Greeter;

final class YamlGreeter extends AbstractGreeter
{
    protected function getSource(): string
    {
        return 'yaml';
    }
}
