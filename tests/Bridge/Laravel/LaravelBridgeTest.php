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

use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelClassAliasPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelConsoleComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDatabaseNamespacePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDynamicComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelGeneratedCodePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelOncePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelProviderPartitionPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelQueuedJobHandlerPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelRealTimeFacadePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelSerializedClosurePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Scoper\BladeScoper;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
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
#[CoversClass(LaravelBridge::class)]
final class LaravelBridgeTest extends TestCase
{
    private const PREFIX = 'Foo';

    public function test_it_creates_the_laravel_patchers(): void
    {
        $expected = [
            new LaravelConsoleComponentPatcher(),
            new LaravelDatabaseNamespacePatcher(),
            new LaravelClassAliasPatcher(),
            new LaravelRealTimeFacadePatcher(),
            new LaravelSerializedClosurePatcher(),
            new LaravelProviderPartitionPatcher(),
            new LaravelQueuedJobHandlerPatcher(),
            new LaravelOncePatcher(),
            new LaravelGeneratedCodePatcher(),
            new LaravelDynamicComponentPatcher(),
        ];

        $actual = (new LaravelBridge())->createPatchers();

        self::assertEquals($expected, $actual);
    }

    public function test_it_decorates_the_scoper_with_the_blade_scoper(): void
    {
        $decoratedScoper = new FakeScoper();
        $symbolReflector = self::createSymbolReflector();

        $expected = new BladeScoper($decoratedScoper, self::PREFIX, $symbolReflector);

        $actual = (new LaravelBridge())->createScoper(
            $decoratedScoper,
            self::PREFIX,
            $symbolReflector,
            new SymbolRecorder(),
        );

        self::assertEquals($expected, $actual);
    }

    public function test_it_creates_the_laravel_composer_file_scoper(): void
    {
        $symbolReflector = self::createSymbolReflector();

        $expected = [
            new LaravelComposerFileScoper(self::PREFIX, $symbolReflector),
        ];

        $actual = (new LaravelBridge())->createComposerFileScopers(
            self::PREFIX,
            $symbolReflector,
        );

        self::assertEquals($expected, $actual);
    }

    private static function createSymbolReflector(): SymbolReflector
    {
        return new ConfigurationSymbolReflector(
            InternalSymbolReflector::createEmpty(),
            SymbolsConfiguration::create(),
        );
    }
}
