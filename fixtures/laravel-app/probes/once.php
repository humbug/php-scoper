<?php

use App\Services\Memoizer;

return static function () {
    $first = new Memoizer('first');
    $second = new Memoizer('second');

    return [
        'first' => [$first->value(), $first->value()],
        'second' => [$second->value(), $second->value()],
        'other' => $second->other(),
    ];
};
