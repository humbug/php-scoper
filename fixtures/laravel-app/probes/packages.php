<?php

use Illuminate\Foundation\Application;

return static function (Application $app) {
    $packages = require $app->getCachedPackagesPath();
    $greetings = [];

    foreach (array_keys($packages['acme/hello']['aliases']) as $alias) {
        $greetings[$alias] = $alias::greet();
    }

    return [
        'package manifest' => $packages,
        'registered providers' => (require $app->getCachedServicesPath())['providers'],
        'greetings of the package aliases' => $greetings,
    ];
};
