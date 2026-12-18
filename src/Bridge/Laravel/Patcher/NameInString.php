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

use Humbug\PhpScoper\NotInstantiable;
use Humbug\PhpScoper\PhpParser\NamePrefix;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function preg_replace;
use function str_replace;
use function strrev;
use function strspn;
use function trim;

/**
 * Prefixes a class name or a namespace written in a PHP string, in which the
 * namespace separators may be escaped, e.g. `Illuminate\\Queue\\Queue`. The
 * name is left as written when it is already prefixed or excluded; otherwise
 * it is written with escaped separators, which are valid in every quoted
 * string.
 *
 * @internal
 */
final class NameInString
{
    use NotInstantiable;

    /**
     * Matches the namespaces that may already precede a name.
     */
    public const LEADING_NAMESPACES_REGEX = '(?:\w+\\\{1,2})*';

    private const SEPARATOR = '\\\\';

    public static function resolve(string $name): string
    {
        return trim(
            (string) preg_replace('/\\\+/', '\\', $name),
            '\\',
        );
    }

    public static function prefixClass(
        string $class,
        string $prefix,
        SymbolReflector $symbolReflector,
    ): string {
        $resolvedClass = self::resolve($class);

        return NamePrefix::isPrefixed($resolvedClass, $prefix) || $symbolReflector->isClassExcluded($resolvedClass)
            ? $class
            : self::prefix($class, $prefix);
    }

    /**
     * A namespace is excluded when itself or one of its parent namespaces is
     * excluded.
     */
    public static function prefixNamespace(
        string $namespace,
        string $prefix,
        SymbolReflector $symbolReflector,
    ): string {
        $resolvedNamespace = self::resolve($namespace);

        return NamePrefix::isPrefixed($resolvedNamespace, $prefix) || $symbolReflector->isExcludedNamespace($resolvedNamespace)
            ? $namespace
            : self::prefix($namespace, $prefix);
    }

    private static function prefix(string $name, string $prefix): string
    {
        $leadingSeparator = strspn($name, '\\') > 0 ? self::SEPARATOR : '';
        $trailingSeparator = strspn(strrev($name), '\\') > 0 ? self::SEPARATOR : '';

        return $leadingSeparator
            .str_replace('\\', self::SEPARATOR, $prefix.'\\'.self::resolve($name))
            .$trailingSeparator;
    }
}
