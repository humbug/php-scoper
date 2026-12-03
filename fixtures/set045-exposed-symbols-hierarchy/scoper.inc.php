<?php declare(strict_types=1);

return [
    'exclude-files' => [
        __DIR__.'/index.php',
    ],
    'expose-classes' => [
        'Set045\Polyfill\PhpTokenLike',
    ],
    'exclude-classes' => [
        'StringableLike',
    ],
];
