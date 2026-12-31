<?php

namespace App\Greeter;

final class XmlGreeter extends AbstractGreeter
{
    protected function getSource(): string
    {
        return 'xml';
    }
}
