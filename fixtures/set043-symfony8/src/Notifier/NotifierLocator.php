<?php

namespace App\Notifier;

use Psr\Container\ContainerInterface;

final class NotifierLocator
{
    public function __construct(
        private readonly ContainerInterface $notifiers,
    ) {
    }

    public function notify(string $channel, string $message): string
    {
        return $this->notifiers->get($channel)->notify($message);
    }
}
