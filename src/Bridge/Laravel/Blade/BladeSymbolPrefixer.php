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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\Bridge\Laravel\Quoting;
use Humbug\PhpScoper\PhpParser\NamePrefix;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function ltrim;
use function str_starts_with;

/**
 * Prefixes a name the way the PHP scoper prefixes a fully-qualified name. A
 * name of the global namespace is never prefixed: it is either internal, a
 * class alias resolved at run time or a helper exposed by its function alias.
 *
 * @internal
 */
final readonly class BladeSymbolPrefixer
{
    public function __construct(
        private string $prefix,
        private SymbolReflector $symbolReflector,
    ) {
    }

    /**
     * @param string $name Name relative to the global namespace, with or without a leading namespace separator
     */
    public function prefix(string $name, SymbolKind $kind): string
    {
        return $this->isPrefixable(ltrim($name, '\\'), $kind)
            ? $this->addPrefix($name)
            : $name;
    }

    /**
     * @param string $name Name as written in a string literal
     */
    public function prefixQuoted(string $name, SymbolKind $kind, Quoting $quoting): string
    {
        return $this->isPrefixable(QuotedName::resolve($name), $kind)
            ? QuotedName::prefix($name, $this->prefix, $quoting, false)
            : $name;
    }

    /**
     * Prefixes the namespace of a grouped import, e.g. `App\Models` in
     * `use App\Models\{Post, User}`, unless one of the imported symbols must
     * not be prefixed.
     *
     * @param list<array{string, SymbolKind}> $members Names relative to the namespace
     */
    public function prefixGroupNamespace(string $namespace, array $members): string
    {
        $resolvedNamespace = ltrim($namespace, '\\');

        if (NamePrefix::isPrefixed($resolvedNamespace, $this->prefix)
            || $this->symbolReflector->isExcludedNamespace($resolvedNamespace)
        ) {
            return $namespace;
        }

        foreach ($members as [$member, $kind]) {
            if (!$this->isPrefixable($resolvedNamespace.'\\'.$member, $kind)) {
                return $namespace;
            }
        }

        return $this->addPrefix($namespace);
    }

    private function addPrefix(string $name): string
    {
        return str_starts_with($name, '\\')
            ? '\\'.$this->prefix.$name
            : $this->prefix.'\\'.$name;
    }

    private function isPrefixable(string $resolvedName, SymbolKind $kind): bool
    {
        if ($this->symbolReflector->belongsToGlobalNamespace($resolvedName)
            || NamePrefix::isPrefixed($resolvedName, $this->prefix)
        ) {
            return false;
        }

        return match ($kind) {
            SymbolKind::ClassLike => !$this->symbolReflector->isClassExcluded($resolvedName),
            SymbolKind::Function => !$this->symbolReflector->isFunctionExcluded($resolvedName),
            SymbolKind::Constant => !$this->symbolReflector->isClassExcluded($resolvedName)
                && !$this->symbolReflector->isConstantInternal($resolvedName)
                && !$this->symbolReflector->isExposedConstant($resolvedName),
            SymbolKind::ClassLikeString => !$this->symbolReflector->isClassExcluded($resolvedName)
                && !$this->symbolReflector->isFunctionExcluded($resolvedName)
                && !$this->symbolReflector->isConstantInternal($resolvedName),
        };
    }
}
