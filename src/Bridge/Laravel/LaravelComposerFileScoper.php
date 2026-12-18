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

namespace Humbug\PhpScoper\Bridge\Laravel;

use Humbug\PhpScoper\PhpParser\NamePrefix;
use Humbug\PhpScoper\Scoper\Composer\ComposerFile;
use Humbug\PhpScoper\Scoper\Composer\ComposerFileScoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use PhpParser\Node\Name\FullyQualified;
use stdClass;
use function array_map;
use function get_object_vars;
use function is_array;
use function is_string;
use function ltrim;

/**
 * Prefixes the classes the packages declare for the Laravel package discovery:
 * the service providers and the facades of the aliases. The alias names are
 * left unchanged.
 *
 * @internal
 */
final readonly class LaravelComposerFileScoper implements ComposerFileScoper
{
    private const CLASS_KEYS = ['providers', 'aliases'];

    public function __construct(
        private string $prefix,
        private SymbolReflector $symbolReflector,
    ) {
    }

    public function scopeComposerFile(ComposerFile $file): void
    {
        foreach ($file->getPackages() as $package) {
            $laravel = $package->extra->laravel ?? null;

            if (!($laravel instanceof stdClass)) {
                continue;
            }

            foreach (self::CLASS_KEYS as $key) {
                if (isset($laravel->{$key})) {
                    $laravel->{$key} = $this->prefixClassNames($laravel->{$key});
                }
            }
        }
    }

    private function prefixClassNames(mixed $classNames): mixed
    {
        if (is_string($classNames)) {
            return $this->prefixClassName($classNames);
        }

        if (is_array($classNames)) {
            return array_map($this->prefixClassNameEntry(...), $classNames);
        }

        if ($classNames instanceof stdClass) {
            foreach (get_object_vars($classNames) as $key => $className) {
                $classNames->{$key} = $this->prefixClassNameEntry($className);
            }
        }

        return $classNames;
    }

    private function prefixClassNameEntry(mixed $className): mixed
    {
        return is_string($className)
            ? $this->prefixClassName($className)
            : $className;
    }

    private function prefixClassName(string $className): string
    {
        $normalizedClassName = ltrim($className, '\\');

        if ('' === $normalizedClassName
            || NamePrefix::isPrefixed($normalizedClassName, $this->prefix)
            || $this->symbolReflector->isClassExcluded($normalizedClassName)
        ) {
            return $className;
        }

        return (string) FullyQualified::concat($this->prefix, $normalizedClassName);
    }
}
