<?php

namespace Symfony\Component\Routing\Loader\Configurator;

use App\Controller\ByeController;

return static function (RoutingConfigurator $routes): void {
    $routes->add('bye', '/bye/{name}')
        ->controller(ByeController::class)
        ->methods(['GET']);
};
