<?php

namespace App\Messenger;

final class LegacySerializableGreeting implements \Serializable
{
    public function __construct(
        public string $name = '',
    ) {
    }

    public function serialize(): string
    {
        return $this->name;
    }

    public function unserialize(string $data): void
    {
        $this->name = $data;
    }
}
