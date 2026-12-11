<?php

use Illuminate\Foundation\AliasLoader;

return static fn () => [
    'framework alias' => \Str::upper('framework alias'),
    'application alias' => \Greeter::greet('application alias'),
    'package alias' => \Hello::greet(),
    'unprefixed alias' => class_exists('Hello'),
    'ignored package alias' => class_exists('Ignored'),
    'registered aliases' => array_intersect_key(
        AliasLoader::getInstance()->getAliases(),
        ['Str' => true, 'Greeter' => true, 'Hello' => true, 'Ignored' => true],
    ),
];
