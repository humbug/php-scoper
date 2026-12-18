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

use function str_ends_with;
use function str_replace;

/**
 * A file of the Laravel framework, found either in the framework
 * (laravel/framework/src/Illuminate/Console/…) or in the split package of its
 * component (illuminate/console/…).
 *
 * @internal
 */
final readonly class LaravelFile
{
    private ?string $packagePath;

    private string $frameworkPath;

    /**
     * @param string|null $package   The split package name without the vendor, e.g. "console"; null when the component has no split package.
     * @param string      $directory The directory of the component in the framework, e.g. "Console".
     * @param string      $path      The path within the component, e.g. "View/Components/Factory.php".
     */
    public function __construct(
        ?string $package,
        string $directory,
        string $path,
    ) {
        $this->packagePath = null === $package
            ? null
            : 'illuminate/'.$package.'/'.$path;
        $this->frameworkPath = 'src/Illuminate/'.$directory.'/'.$path;
    }

    public function matches(string $filePath): bool
    {
        $normalizedFilePath = str_replace('\\', '/', $filePath);

        return self::endsWithPath($normalizedFilePath, $this->frameworkPath)
            || (null !== $this->packagePath && self::endsWithPath($normalizedFilePath, $this->packagePath));
    }

    private static function endsWithPath(string $filePath, string $path): bool
    {
        return $filePath === $path
            || str_ends_with($filePath, '/'.$path);
    }
}
