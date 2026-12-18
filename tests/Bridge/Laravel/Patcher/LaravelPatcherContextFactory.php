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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\ScopingContext;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PhpParser\PhpVersion;
use Psr\Log\LoggerInterface;

final class LaravelPatcherContextFactory
{
    /**
     * @param list<string> $excludedNamespaces Names or regexes
     * @param list<string> $excludedClasses
     */
    public static function create(
        array $excludedNamespaces,
        array $excludedClasses,
        LoggerInterface $logger,
    ): ScopingContext {
        $namespaceNames = [];
        $namespaceRegexes = [];

        foreach ($excludedNamespaces as $excludedNamespace) {
            if (str_starts_with($excludedNamespace, '/')) {
                $namespaceRegexes[] = $excludedNamespace;
            } else {
                $namespaceNames[] = $excludedNamespace;
            }
        }

        $symbolsConfiguration = SymbolsConfiguration::create(
            excludedNamespaces: NamespaceRegistry::create($namespaceNames, $namespaceRegexes),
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
