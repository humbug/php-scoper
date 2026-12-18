<?php

namespace App\Notifier;

final class EmailNotifier implements NotifierInterface
{
    public static function getChannel(): string
    {
        return 'email';
    }

    public function notify(string $message): string
    {
        return sprintf('[%s] %s', self::getChannel(), $message);
    }
}
