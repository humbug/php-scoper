<?php

use Isolated\Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Isolated\Humbug\PhpScoper\Patcher\Patcher;
use Isolated\Humbug\PhpScoper\Patcher\ScopingContext;
use Isolated\Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Isolated\Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Isolated\Humbug\PhpScoper\Symbol\SymbolRegistry;
use Isolated\PhpParser\PhpVersion;
use Isolated\Psr\Log\LoggerInterface;
use Isolated\Symfony\Component\Finder\Finder;

return [
    'finders' => [
        (new Finder())
            ->files()
            ->in(__DIR__.DIRECTORY_SEPARATOR.'dir'),
    ],
    'patchers' => [
        new class implements Patcher {
            public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
            {
                $symbolsConfiguration = $context->getSymbolsConfiguration();

                self::useIsolatedClasses(
                    $context->getPhpVersion(),
                    $symbolsConfiguration,
                    $symbolsConfiguration->getExcludedNamespaces(),
                    $symbolsConfiguration->getExcludedClasses(),
                    $context->getSymbolReflector(),
                    $context->getLogger(),
                );

                return $contents;
            }

            private static function useIsolatedClasses(
                PhpVersion $phpVersion,
                SymbolsConfiguration $symbolsConfiguration,
                NamespaceRegistry $namespaceRegistry,
                SymbolRegistry $symbolRegistry,
                SymbolReflector $symbolReflector,
                LoggerInterface $logger,
            ): void {
            }
        },
    ],
];
