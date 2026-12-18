<?php

use App\Facades\Greeter;
use Illuminate\Support\Facades\Facade;

return [
    'aliases' => Facade::defaultAliases()->merge([
        'Greeter' => Greeter::class,
    ])->toArray(),
];
