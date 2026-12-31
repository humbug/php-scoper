<?php

namespace App;

class Journal
{
    public static function record(string $entry): void
    {
        file_put_contents(self::path(), $entry.PHP_EOL, FILE_APPEND);
    }

    /**
     * @return list<string>
     */
    public static function flush(): array
    {
        if (!file_exists(self::path())) {
            return [];
        }

        $entries = file(self::path(), FILE_IGNORE_NEW_LINES);

        unlink(self::path());

        return $entries;
    }

    private static function path(): string
    {
        return storage_path('app/journal.txt');
    }
}
