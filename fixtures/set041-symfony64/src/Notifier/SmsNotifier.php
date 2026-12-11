<?php

namespace App\Notifier;

final class SmsNotifier implements NotifierInterface
{
    public static function getChannel(): string
    {
        return 'sms';
    }

    public function notify(string $message): string
    {
        return sprintf('[%s] %s', self::getChannel(), $message);
    }
}
