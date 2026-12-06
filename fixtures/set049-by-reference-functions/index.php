<?php

declare(strict_types=1);

require file_exists(__DIR__.'/vendor/scoper-autoload.php')
    ? __DIR__.'/vendor/scoper-autoload.php'
    : __DIR__.'/vendor/autoload.php';

$counter = 1;
increment($counter);
increment($counter, step: 5);
echo 'increment: ', $counter, PHP_EOL;

$count = split_into('a-b-c', parts: $parts);
echo 'split_into: ', $count, ' ', implode(',', $parts), PHP_EOL;

$first = 'a';
$second = 'b';
append_suffix('!', $first, $second);
echo 'append_suffix: ', $first, ' ', $second, PHP_EOL;

$sharedCounter = &shared_counter();
$sharedCounter = 42;
echo 'shared_counter: ', shared_counter(), PHP_EOL;
