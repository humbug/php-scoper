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
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function Safe\preg_replace_callback;
use function sprintf;

/**
 * Prefixes the namespaces from which Laravel guesses the class names of the
 * Eloquent factories, of the models and of the seeders, and the default
 * seeder of the `db:seed` command.
 *
 * @internal
 */
final readonly class LaravelDatabaseNamespacePatcher implements Patcher
{
    private const FACTORY_NAMESPACE_REGEX = '/(?<quote>[\'"])(?<namespace>'.NameInString::LEADING_NAMESPACES_REGEX.'Database\\\{1,2}Factories\\\{2})\k<quote>/';

    private const APP_NAMESPACE_REGEX = '/(?<start>return\s+)(?<quote>[\'"])(?<namespace>'.NameInString::LEADING_NAMESPACES_REGEX.'App\\\{2})\k<quote>/';

    private const SEEDER_NAMESPACE_REGEX = '/(?<quote>[\'"])(?<namespace>'.NameInString::LEADING_NAMESPACES_REGEX.'Database\\\{1,2}Seeders\\\{2})\k<quote>/';

    private const DEFAULT_SEEDER_REGEX = '/(?<start>[\'"]|--class=)(?<class>'.NameInString::LEADING_NAMESPACES_REGEX.'Database\\\{1,2}Seeders\\\{1,2}DatabaseSeeder)\b/';

    private LaravelFile $factory;

    private LaravelFile $seedCommand;

    public function __construct()
    {
        $this->factory = new LaravelFile('database', 'Database', 'Eloquent/Factories/Factory.php');
        $this->seedCommand = new LaravelFile('database', 'Database', 'Console/Seeds/SeedCommand.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if ($this->factory->matches($filePath)) {
            return self::patchFactory($filePath, $prefix, $contents, $context);
        }

        if ($this->seedCommand->matches($filePath)) {
            return self::patchSeedCommand($filePath, $prefix, $contents, $context);
        }

        return $contents;
    }

    private static function patchFactory(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        $symbolReflector = $context->getSymbolReflector();

        $patchedContents = self::prefixNamespaces(
            self::FACTORY_NAMESPACE_REGEX,
            $prefix,
            $contents,
            $symbolReflector,
            $factoryNamespaceCount,
        );
        $patchedContents = self::prefixNamespaces(
            self::APP_NAMESPACE_REGEX,
            $prefix,
            $patchedContents,
            $symbolReflector,
            $appNamespaceCount,
        );

        if (0 === $factoryNamespaceCount) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the namespace of the factories in "%s". The Eloquent factories may not be found from their models.',
                    $filePath,
                ),
            );
        }

        if (0 === $appNamespaceCount) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the default namespace of the application in "%s". The Eloquent models may not be found from their factories.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private static function patchSeedCommand(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        $symbolReflector = $context->getSymbolReflector();

        $patchedContents = self::prefixNamespaces(
            self::SEEDER_NAMESPACE_REGEX,
            $prefix,
            $contents,
            $symbolReflector,
            $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the namespace of the seeders in "%s". The Laravel command "db:seed" may not find the seeders.',
                    $filePath,
                ),
            );
        }

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            self::DEFAULT_SEEDER_REGEX,
            static fn (array $matches): string => $matches['start']
                .NameInString::prefixClass($matches['class'], $prefix, $symbolReflector),
            $patchedContents,
        );

        return $patchedContents;
    }

    private static function prefixNamespaces(
        string $regex,
        string $prefix,
        string $contents,
        SymbolReflector $symbolReflector,
        ?int &$count,
    ): string {
        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            $regex,
            static fn (array $matches): string => ($matches['start'] ?? '')
                .$matches['quote']
                .NameInString::prefixNamespace($matches['namespace'], $prefix, $symbolReflector)
                .$matches['quote'],
            $contents,
            count: $count,
        );

        return $patchedContents;
    }
}
