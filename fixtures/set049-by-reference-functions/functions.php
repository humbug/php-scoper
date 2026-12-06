<?php

declare(strict_types=1);

function increment(int &$counter, int $step = 1): void
{
    $counter += $step;
}

function split_into(string $value, string $separator = '-', ?array &$parts = null): int
{
    $parts = explode($separator, $value);

    return count($parts);
}

function append_suffix(string $suffix, string &...$values): void
{
    foreach ($values as &$value) {
        $value .= $suffix;
    }
}

function &shared_counter(): int
{
    static $counter = 0;

    return $counter;
}
