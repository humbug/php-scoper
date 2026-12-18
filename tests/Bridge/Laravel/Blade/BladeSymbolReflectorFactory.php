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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;

final class BladeSymbolReflectorFactory
{
    public static function create(SymbolsConfiguration $symbolsConfiguration): SymbolReflector
    {
        return (new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createWithPhpStormStubs()))
            ->create($symbolsConfiguration);
    }
}
