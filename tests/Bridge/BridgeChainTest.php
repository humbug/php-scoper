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

namespace Humbug\PhpScoper\Bridge;

use Humbug\PhpScoper\Bridge\Laravel\LaravelBridge;
use Humbug\PhpScoper\Bridge\Symfony\SymfonyBridge;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\DummyPatcher;
use Humbug\PhpScoper\Scoper\Composer\DummyComposerFileScoper;
use Humbug\PhpScoper\Scoper\FakeScoper;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(BridgeChain::class)]
final class BridgeChainTest extends TestCase
{
    private const PREFIX = 'Foo';

    public function test_it_can_be_created_with_the_built_in_bridges(): void
    {
        $expected = new BridgeChain([
            new SymfonyBridge(),
            new LaravelBridge(),
        ]);

        $actual = BridgeChain::createWithBuiltInBridges();

        self::assertEquals($expected, $actual);
    }

    public function test_it_creates_the_patchers_of_each_bridge_in_order(): void
    {
        $patcherA1 = new DummyPatcher();
        $patcherA2 = new DummyPatcher();
        $patcherC = new DummyPatcher();

        $bridge = new BridgeChain([
            new DummyBridge(patchers: [$patcherA1, $patcherA2]),
            new DummyBridge(patchers: []),
            new DummyBridge(patchers: [$patcherC]),
        ]);

        $actual = $bridge->createPatchers();

        self::assertSame([$patcherA1, $patcherA2, $patcherC], $actual);
    }

    public function test_it_decorates_the_scoper_with_each_bridge_the_first_one_outermost(): void
    {
        $decoratedScoper = new FakeScoper();
        $symbolReflector = self::createSymbolReflector();
        $symbolRecorder = new SymbolRecorder();

        $bridge = new BridgeChain([
            new DummyBridge(name: 'A'),
            new DummyBridge(name: 'B'),
        ]);

        $expected = new DummyBridgeScoper(
            'A',
            new DummyBridgeScoper(
                'B',
                $decoratedScoper,
                self::PREFIX,
                $symbolReflector,
                $symbolRecorder,
            ),
            self::PREFIX,
            $symbolReflector,
            $symbolRecorder,
        );

        $actual = $bridge->createScoper(
            $decoratedScoper,
            self::PREFIX,
            $symbolReflector,
            $symbolRecorder,
        );

        self::assertEquals($expected, $actual);
    }

    public function test_it_creates_the_composer_file_scopers_of_each_bridge_in_order(): void
    {
        $composerFileScoperA1 = new DummyComposerFileScoper();
        $composerFileScoperA2 = new DummyComposerFileScoper();
        $composerFileScoperC = new DummyComposerFileScoper();

        $bridge = new BridgeChain([
            new DummyBridge(composerFileScopers: [$composerFileScoperA1, $composerFileScoperA2]),
            new DummyBridge(composerFileScopers: []),
            new DummyBridge(composerFileScopers: [$composerFileScoperC]),
        ]);

        $actual = $bridge->createComposerFileScopers(
            self::PREFIX,
            self::createSymbolReflector(),
        );

        self::assertSame(
            [$composerFileScoperA1, $composerFileScoperA2, $composerFileScoperC],
            $actual,
        );
    }

    public function test_it_contributes_nothing_without_bridges(): void
    {
        $decoratedScoper = new FakeScoper();
        $symbolReflector = self::createSymbolReflector();

        $bridge = new BridgeChain([]);

        self::assertSame([], $bridge->createPatchers());
        self::assertSame(
            $decoratedScoper,
            $bridge->createScoper(
                $decoratedScoper,
                self::PREFIX,
                $symbolReflector,
                new SymbolRecorder(),
            ),
        );
        self::assertSame([], $bridge->createComposerFileScopers(self::PREFIX, $symbolReflector));
    }

    private static function createSymbolReflector(): SymbolReflector
    {
        return new ConfigurationSymbolReflector(
            InternalSymbolReflector::createEmpty(),
            SymbolsConfiguration::create(),
        );
    }
}
