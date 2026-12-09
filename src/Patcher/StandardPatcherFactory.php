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

namespace Humbug\PhpScoper\Patcher;

/**
 * Creates the patcher of the configuration: the built-in patchers followed by
 * the configured ones.
 *
 * @phpstan-import-type PatcherCallable from Patcher
 *
 * @internal
 */
final readonly class StandardPatcherFactory implements PatcherFactory
{
    /**
     * @param array<PatcherCallable|Patcher> $configuredPatchers
     */
    public function createPatcher(array $configuredPatchers): Patcher
    {
        return new PatcherChain([
            new SymfonyParentTraitPatcher(),
            new SymfonyPatcher(),
            ...$configuredPatchers,
        ]);
    }
}
