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

namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

use function str_ends_with;
use function str_replace;

/**
 * A file of a Symfony package, found either in its split package
 * (symfony/dependency-injection/…) or in the monorepo
 * (src/Symfony/Component/DependencyInjection/…).
 *
 * @internal
 */
final readonly class SymfonyFile
{
    private string $packagePath;

    private string $monorepoPath;

    public function __construct(
        string $package,
        string $directory,
        string $path,
    ) {
        $this->packagePath = 'symfony/'.$package.'/'.$path;
        $this->monorepoPath = 'src/Symfony/'.$directory.'/'.$path;
    }

    public function matches(string $filePath): bool
    {
        $normalizedFilePath = str_replace('\\', '/', $filePath);

        return self::endsWithPath($normalizedFilePath, $this->packagePath)
            || self::endsWithPath($normalizedFilePath, $this->monorepoPath);
    }

    private static function endsWithPath(string $filePath, string $path): bool
    {
        return $filePath === $path
            || str_ends_with($filePath, '/'.$path);
    }
}
