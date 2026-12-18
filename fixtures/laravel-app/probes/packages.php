<?php

use Illuminate\Foundation\Application;

return static fn (Application $app) => [
    'hello bound' => $app->bound('hello'),
    'ignored bound' => $app->bound('ignored'),
    'providers' => array_keys($app->getLoadedProviders()),
    'package manifest' => require $app->getCachedPackagesPath(),
];
