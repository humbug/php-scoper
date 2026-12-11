<?php

use Illuminate\Contracts\Console\Kernel;

// Usage: php probe.php <name>
//
// Boots the application, runs probes/<name>.php and prints its result.

require __DIR__.'/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $result = (require __DIR__.'/probes/'.$argv[1].'.php')($app);
} catch (Throwable $throwable) {
    do {
        echo get_class($throwable).': '.$throwable->getMessage().PHP_EOL;
    } while ($throwable = $throwable->getPrevious());

    exit(1);
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
