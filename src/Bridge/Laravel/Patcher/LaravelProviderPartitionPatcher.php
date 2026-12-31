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

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use function Safe\preg_replace_callback;
use function sprintf;

/**
 * Prefixes the namespace by which the application tells the service providers
 * of the framework from the ones of the packages, so that the framework
 * providers are still registered first.
 *
 * @internal
 */
final readonly class LaravelProviderPartitionPatcher implements Patcher
{
    private const FRAMEWORK_NAMESPACE_REGEX = '/(?<start>str_starts_with\(\s*\$provider\s*,\s*)(?<quote>[\'"])(?<namespace>'.NameInString::LEADING_NAMESPACES_REGEX.'Illuminate\\\{2})\k<quote>/';

    private LaravelFile $application;

    public function __construct()
    {
        $this->application = new LaravelFile(null, 'Foundation', 'Application.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->application->matches($filePath)) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            self::FRAMEWORK_NAMESPACE_REGEX,
            static fn (array $matches): string => $matches['start']
                .$matches['quote']
                .NameInString::prefixNamespace($matches['namespace'], $prefix, $symbolReflector)
                .$matches['quote'],
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find how the framework service providers are told from the package ones in "%s". The Laravel package providers may be registered before the framework providers.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
