<?php

use Humbug\PhpScoper\Patcher\ScopingContext;
use Isolated\PhpParser\PhpVersion;
use Isolated\Symfony\Component\Finder\Finder;

$getPhpVersion = static fn (ScopingContext $context): PhpVersion => $context->getPhpVersion();

return [
    'finders' => [
        (new Finder())
            ->files()
            ->in(__DIR__.DIRECTORY_SEPARATOR.'dir'),
    ],
    'patchers' => [
        static function (string $filePath, string $prefix, string $contents, ScopingContext $context) use ($getPhpVersion): string {
            $getPhpVersion($context);

            return $contents;
        },
    ],
];
