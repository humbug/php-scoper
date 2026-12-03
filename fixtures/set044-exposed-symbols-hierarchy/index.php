<?php declare(strict_types=1);

require file_exists(__DIR__.'/vendor/scoper-autoload.php')
    ? __DIR__.'/vendor/scoper-autoload.php'
    : __DIR__.'/vendor/autoload.php';

$token = new PhpTokenLike();

echo ($token instanceof StringableLike ? 'OK.' : 'KO.').PHP_EOL;
