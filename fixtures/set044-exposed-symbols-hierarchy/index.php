<?php declare(strict_types=1);

require file_exists(__DIR__.'/vendor/scoper-autoload.php')
    ? __DIR__.'/vendor/scoper-autoload.php'
    : __DIR__.'/vendor/autoload.php';

$token = new PhpTokenLike();

// The autoloader registered to expose the classes must be unregistered.
$hasClosureAutoloader = [] !== array_filter(
    spl_autoload_functions(),
    static fn ($autoloader) => $autoloader instanceof Closure,
);

echo ($token instanceof StringableLike && !$hasClosureAutoloader ? 'OK.' : 'KO.').PHP_EOL;
