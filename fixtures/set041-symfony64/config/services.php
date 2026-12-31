<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use App\Greeter\AbstractGreeter;
use App\Greeter\PhpGreeter;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('app.abstract_php_greeter', AbstractGreeter::class)
        ->abstract()
        ->call('setGreeting', [param('app.greeting')]);

    $services->set('app.php_greeter', PhpGreeter::class)
        ->parent('app.abstract_php_greeter')
        ->tag('app.greeter');

    $services->load('App\\Formatter\\', '../src/Formatter/*Formatter.php')
        ->tag('app.formatter');
};
