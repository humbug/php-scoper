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

namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\ScopingContext;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PhpParser\PhpVersion;
use Psr\Log\LoggerInterface;

final class SymfonyPatcherContextFactory
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedNamespaceRegexes
     * @param list<string> $excludedClasses
     * @param list<string> $exposedClasses
     */
    public static function create(
        array $excludedNamespaces,
        LoggerInterface $logger,
        array $excludedNamespaceRegexes = [],
        array $excludedClasses = [],
        array $exposedClasses = [],
    ): ScopingContext {
        $symbolsConfiguration = SymbolsConfiguration::create(
            excludedNamespaces: NamespaceRegistry::create($excludedNamespaces, $excludedNamespaceRegexes),
            exposedClasses: SymbolRegistry::create($exposedClasses),
            excludedClasses: SymbolRegistry::create($excludedClasses),
        );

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
