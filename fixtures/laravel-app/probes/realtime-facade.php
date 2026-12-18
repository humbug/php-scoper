<?php

use Facades\App\Services\Greeter;

return static fn () => [
    'greeting' => Greeter::greet('real-time facade'),
    'facade root' => get_class(Greeter::getFacadeRoot()),
];
