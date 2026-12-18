<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

// Usage: php request.php <uri>
//
// Handles a GET request through the HTTP kernel and prints the status and the
// body of the response. The body of a server error is replaced by its title,
// the exception which caused it and whether the body shows its message.

require __DIR__.'/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Kernel::class);
$request = Request::create($argv[1]);
$response = $kernel->handle($request);
$body = (string) $response->getContent();

echo 'Status: '.$response->getStatusCode().PHP_EOL;

if ($response->isServerError()) {
    if (1 === preg_match('~<title>(.*?)</title>~s', $body, $matches)) {
        echo 'Title: '.trim($matches[1]).PHP_EOL;
    }

    $throwable = $response->exception ?? null;

    while (null !== $throwable) {
        echo get_class($throwable).': '.$throwable->getMessage().PHP_EOL;
        echo 'Message in the body: '.(str_contains($body, e($throwable->getMessage())) ? 'yes' : 'no').PHP_EOL;

        $throwable = $throwable->getPrevious();
    }
} else {
    echo $body.PHP_EOL;
}

$kernel->terminate($request, $response);
