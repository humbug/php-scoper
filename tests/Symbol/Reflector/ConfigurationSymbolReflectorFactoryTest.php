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

namespace Humbug\PhpScoper\Symbol\Reflector;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ConfigurationSymbolReflectorFactory::class)]
final class ConfigurationSymbolReflectorFactoryTest extends TestCase
{
    public function test_it_can_create_a_reflector(): void
    {
        $symbolsConfiguration = SymbolsConfiguration::create(
            excludedClasses: SymbolRegistry::create(['Acme\Foo']),
            excludedFunctions: SymbolRegistry::create(['Acme\main']),
            excludedConstants: SymbolRegistry::createForConstants(['Acme\BAR']),
        );

        $factory = new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createEmpty());

        $expected = new ConfigurationSymbolReflector(
            InternalSymbolReflector::createEmpty()->withAdditionalSymbols(
                SymbolRegistry::create(['Acme\Foo']),
                SymbolRegistry::create(['Acme\main']),
                SymbolRegistry::createForConstants(['Acme\BAR']),
            ),
            $symbolsConfiguration,
        );

        $actual = $factory->create($symbolsConfiguration);

        self::assertEquals($expected, $actual);
    }
}
