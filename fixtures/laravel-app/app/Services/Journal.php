<?php

namespace App\Services;

class Journal
{
    public function __construct(private string $path)
    {
    }

    public function record(string $entry): void
    {
        file_put_contents($this->path, $entry.PHP_EOL, FILE_APPEND);
    }

    /**
     * @return list<string>
     */
    public function flush(): array
    {
        if (!file_exists($this->path)) {
            return [];
        }

        $entries = file($this->path, FILE_IGNORE_NEW_LINES);

        unlink($this->path);

        return $entries;
    }
}
