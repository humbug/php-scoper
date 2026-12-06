<?php

declare(strict_types=1);

namespace Acme;

use function file_exists;

require file_exists(__DIR__.'/vendor/scoper-autoload.php')
    ? __DIR__.'/vendor/scoper-autoload.php'
    : __DIR__.'/vendor/autoload.php';

dump('foo', 'bar');
dump(label: 'baz');

require __DIR__.'/functions.php';

$counter = 1;
increment($counter);
increment($counter, step: 5);
dump($counter);
