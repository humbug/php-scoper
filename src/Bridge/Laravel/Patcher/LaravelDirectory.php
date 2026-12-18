<?php

declare(strict_types=1);

/*
 * This file is part of the humbug/php-scoper package.
 *
 * Copyright (c) 2017 Théo FIDRY <theo.fidry@gmail.com>,
 *                    Pádraic Brady <padraic.brady@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use function str_contains;
use function str_replace;
use function str_starts_with;

/**
 * A directory of the Laravel framework, found either in the framework
 * (laravel/framework/src/Illuminate/View/Compilers/) or in the split package
 * of its component (illuminate/view/Compilers/).
 *
 * @internal
 */
final readonly class LaravelDirectory
{
    private string $packagePath;

    private string $frameworkPath;

    /**
     * @param string $package   The split package name without the vendor, e.g. "view".
     * @param string $directory The directory of the component in the framework, e.g. "View".
     * @param string $path      The path within the component, e.g. "Compilers".
     */
    public function __construct(
        string $package,
        string $directory,
        string $path,
    ) {
        $this->packagePath = 'illuminate/'.$package.'/'.$path.'/';
        $this->frameworkPath = 'src/Illuminate/'.$directory.'/'.$path.'/';
    }

    public function contains(string $filePath): bool
    {
        $normalizedFilePath = str_replace('\\', '/', $filePath);

        return self::containsPath($normalizedFilePath, $this->frameworkPath)
            || self::containsPath($normalizedFilePath, $this->packagePath);
    }

    private static function containsPath(string $filePath, string $path): bool
    {
        return str_starts_with($filePath, $path)
            || str_contains($filePath, '/'.$path);
    }
}
