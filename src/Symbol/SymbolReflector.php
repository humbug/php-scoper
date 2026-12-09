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

namespace Humbug\PhpScoper\Symbol;

// TODO: a Reflector namespace?
// TODO: review public API service descriptions
interface SymbolReflector
{
    public function isClassInternal(string $name): bool;

    public function isFunctionInternal(string $name): bool;

    public function isConstantInternal(string $name): bool;

    public function isClassExcluded(string $name): bool;

    public function isFunctionExcluded(string $name): bool;

    public function belongsToExcludedNamespace(string $name): bool;

    public function isExposedClass(string $resolvedName): bool;

    public function isExposedFunction(string $resolvedName): bool;

    public function isExposedConstant(string $name): bool;
}
