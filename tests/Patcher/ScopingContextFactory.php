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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use PhpParser\PhpVersion;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class ScopingContextFactory
{
    public static function create(
        ?SymbolsConfiguration $symbolsConfiguration = null,
        LoggerInterface $logger = new NullLogger(),
    ): ScopingContext {
        $symbolsConfiguration ??= SymbolsConfiguration::create();

        return new ScopingContext(
            phpVersion: PhpVersion::getHostVersion(),
            preserveFormatting: false,
            symbolsConfiguration: $symbolsConfiguration,
            symbolReflector: (new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createEmpty()))
                ->create($symbolsConfiguration),
            logger: $logger,
        );
    }
}
