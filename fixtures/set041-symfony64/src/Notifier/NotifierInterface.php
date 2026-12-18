<?php

namespace App\Notifier;

interface NotifierInterface
{
    public static function getChannel(): string;

    public function notify(string $message): string;
}
