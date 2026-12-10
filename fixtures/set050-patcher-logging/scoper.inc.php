<?php

declare(strict_types=1);

use Humbug\PhpScoper\Patcher\ScopingContext;

return [
    'prefix' => 'Prefix',
    'patchers' => [
        static function (string $filePath, string $prefix, string $contents, ScopingContext $context): string {
            $levels = [
                'emergency',
                'alert',
                'critical',
                'error',
                'warning',
                'notice',
                'info',
                'debug',
            ];

            foreach ($levels as $level) {
                $context->getLogger()->log(
                    $level,
                    sprintf('Message logged at the level "%s".', $level),
                );
            }

            return $contents;
        },
    ],
];
