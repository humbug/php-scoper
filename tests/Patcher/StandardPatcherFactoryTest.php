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

use Humbug\PhpScoper\Bridge\DummyBridge;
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
        $bridgePatcher = new DummyPatcher();

        $expected = new PatcherChain([$bridgePatcher]);

        $actual = (new StandardPatcherFactory(new DummyBridge(patchers: [$bridgePatcher])))->createPatcher([]);

        self::assertEquals($expected, $actual);
    }

    public function test_it_adds_the_configured_patchers_after_the_ones_of_the_bridge(): void
    {
        $this->registerComparator(new ClosureIdentityComparator());

        $bridgePatcher = new DummyPatcher();
        $configuredPatcher = new FakePatcher();
        $configuredCallable = static fn (string $filePath, string $prefix, string $contents): string => $contents;

        $expected = new PatcherChain([
            $bridgePatcher,
            $configuredPatcher,
            $configuredCallable,
        ]);

        $actual = (new StandardPatcherFactory(new DummyBridge(patchers: [$bridgePatcher])))->createPatcher([
            $configuredPatcher,
            $configuredCallable,
        ]);

        self::assertEquals($expected, $actual);
    }
}
