<?php

namespace App\Support;

class Html
{
    /**
     * @return list<string>
     */
    public static function toTextLines(string $html): array
    {
        $body = preg_replace('~^.*<body[^>]*>~s', '', $html);
        $lines = array_map(trim(...), explode("\n", strip_tags($body)));

        return array_values(array_filter($lines, static fn (string $line) => '' !== $line));
    }
}
