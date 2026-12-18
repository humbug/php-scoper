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

namespace Humbug\PhpScoper\Bridge\Symfony;

use Humbug\PhpScoper\Bridge\Symfony\Patcher\SymfonyClassNameLengthPatcher;
use Humbug\PhpScoper\Bridge\Symfony\Patcher\SymfonyCodeTemplatePatcher;
use Humbug\PhpScoper\Bridge\Symfony\Patcher\SymfonyRuntimePatcher;
use Humbug\PhpScoper\Bridge\Symfony\Scoper\SymfonyScoper;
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
#[CoversClass(SymfonyBridge::class)]
final class SymfonyBridgeTest extends TestCase
{
    private const PREFIX = 'Foo';

    public function test_it_creates_the_symfony_patchers(): void
    {
        $expected = [
            new SymfonyClassNameLengthPatcher(),
            new SymfonyCodeTemplatePatcher(),
            new SymfonyRuntimePatcher(),
        ];

        $actual = (new SymfonyBridge())->createPatchers();

        self::assertEquals($expected, $actual);
    }

    public function test_it_decorates_the_scoper_with_the_symfony_scoper(): void
    {
        $decoratedScoper = new FakeScoper();
        $symbolReflector = self::createSymbolReflector();
        $symbolRecorder = new SymbolRecorder();

        $expected = new SymfonyScoper(
            $decoratedScoper,
            self::PREFIX,
            $symbolReflector,
        );

        $actual = (new SymfonyBridge())->createScoper(
            $decoratedScoper,
            self::PREFIX,
            $symbolReflector,
            $symbolRecorder,
        );

        self::assertEquals($expected, $actual);
    }

    public function test_it_creates_no_composer_file_scoper(): void
    {
        $actual = (new SymfonyBridge())->createComposerFileScopers(
            self::PREFIX,
            self::createSymbolReflector(),
        );

        self::assertSame([], $actual);
    }

    private static function createSymbolReflector(): SymbolReflector
    {
        return new ConfigurationSymbolReflector(
            InternalSymbolReflector::createEmpty(),
            SymbolsConfiguration::create(),
        );
    }
}
