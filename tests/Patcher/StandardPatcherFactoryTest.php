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

use Humbug\PhpScoper\PHPUnit\Comparator\ClosureIdentityComparator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(StandardPatcherFactory::class)]
final class StandardPatcherFactoryTest extends TestCase
{
    public function test_it_creates_a_patcher_without_configured_patchers(): void
    {
        $expected = new PatcherChain([
            new SymfonyParentTraitPatcher(),
            new SymfonyPatcher(),
        ]);

        $actual = (new StandardPatcherFactory())->createPatcher([]);

        self::assertEquals($expected, $actual);
    }

    public function test_it_adds_the_configured_patchers_after_the_built_in_ones(): void
    {
        $this->registerComparator(new ClosureIdentityComparator());

        $configuredPatcher = new FakePatcher();
        $configuredCallable = static fn (string $filePath, string $prefix, string $contents): string => $contents;

        $expected = new PatcherChain([
            new SymfonyParentTraitPatcher(),
            new SymfonyPatcher(),
            $configuredPatcher,
            $configuredCallable,
        ]);

        $actual = (new StandardPatcherFactory())->createPatcher([
            $configuredPatcher,
            $configuredCallable,
        ]);

        self::assertEquals($expected, $actual);
    }
}
