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
 * Prefixes the namespace from which the console output components, e.g.
 * `$this->components->info()`, are resolved.
 *
 * @internal
 */
final readonly class LaravelConsoleComponentPatcher implements Patcher
{
    private const NAMESPACE_REGEX = '/(?<quote>[\'"])(?<namespace>\\\{0,2}'.NameInString::LEADING_NAMESPACES_REGEX.'Illuminate\\\{1,2}Console\\\{1,2}View\\\{1,2}Components\\\{2})\k<quote>/';

    private LaravelFile $factory;

    public function __construct()
    {
        $this->factory = new LaravelFile('console', 'Console', 'View/Components/Factory.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->factory->matches($filePath)) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            self::NAMESPACE_REGEX,
            static fn (array $matches): string => $matches['quote']
                .NameInString::prefixNamespace($matches['namespace'], $prefix, $symbolReflector)
                .$matches['quote'],
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the namespace of the console components in "%s". The Laravel commands may fail with "Console component [...] not found".',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
