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
use Humbug\PhpScoper\PhpParser\NamePrefix;
use function preg_replace_callback;
use function sprintf;
use function str_contains;
use function str_replace;

/**
 * Makes the real-time facades work, e.g. `use Facades\App\Services\Greeter`:
 *
 * - Prefixes the namespace which marks a class as a real-time facade.
 * - Makes the generated facade target the prefixed class when it exists; this
 *   can only be known when the facade is loaded.
 * - Prefixes the base class of the facade in the template it is generated from.
 *
 * @internal
 */
final readonly class LaravelRealTimeFacadePatcher implements Patcher
{
    private const FACADE_NAMESPACE_REGEX = '/(?<start>\$facadeNamespace\s*=\s*)(?<quote>[\'"])(?<namespace>'.NameInString::LEADING_NAMESPACES_REGEX.'Facades\\\{2})\k<quote>/';

    private const FACADE_TARGET_REGEX = '/\\\?substr\(\s*\$alias\s*,\s*\\\?strlen\(\s*static::\$facadeNamespace\s*\)\s*\)/';

    private const SCOPED_FACADE_TARGET_MARKER = '$unprefixedTarget';

    private const SCOPED_FACADE_TARGET = <<<'PHP'
        (static fn (string $unprefixedTarget): string => \class_exists('{prefix}'.$unprefixedTarget) || \interface_exists('{prefix}'.$unprefixedTarget) ? '{prefix}'.$unprefixedTarget : $unprefixedTarget)({target})
        PHP;

    private const FACADE_IMPORT_REGEX = '/(?<start>^use\s+)(?<class>\\\?'.NameInString::LEADING_NAMESPACES_REGEX.'Illuminate\\\Support\\\Facades\\\Facade)(?=\s*;)/m';

    private LaravelFile $aliasLoader;

    private LaravelFile $facadeStub;

    public function __construct()
    {
        $this->aliasLoader = new LaravelFile(null, 'Foundation', 'AliasLoader.php');
        $this->facadeStub = new LaravelFile(null, 'Foundation', 'stubs/facade.stub');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if ($this->aliasLoader->matches($filePath)) {
            return self::patchAliasLoader($filePath, $prefix, $contents, $context);
        }

        if ($this->facadeStub->matches($filePath)) {
            return self::patchFacadeStub($filePath, $prefix, $contents, $context);
        }

        return $contents;
    }

    private static function patchAliasLoader(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        $symbolReflector = $context->getSymbolReflector();

        $patchedContents = (string) preg_replace_callback(
            self::FACADE_NAMESPACE_REGEX,
            static fn (array $matches): string => $matches['start']
                .$matches['quote']
                .NameInString::prefixNamespace($matches['namespace'], $prefix, $symbolReflector)
                .$matches['quote'],
            $contents,
            count: $namespaceCount,
        );

        if (0 === $namespaceCount) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the namespace of the real-time facades in "%s". The Laravel real-time facades may not be found.',
                    $filePath,
                ),
            );
        }

        if (str_contains($contents, self::SCOPED_FACADE_TARGET_MARKER)) {
            return $patchedContents;
        }

        $patchedContents = (string) preg_replace_callback(
            self::FACADE_TARGET_REGEX,
            static fn (array $matches): string => str_replace(
                ['{prefix}', '{target}'],
                [
                    str_replace('\\', '\\\\', $prefix.'\\'),
                    $matches[0],
                ],
                self::SCOPED_FACADE_TARGET,
            ),
            $patchedContents,
            count: $targetCount,
        );

        if (0 === $targetCount) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find where the class of a real-time facade is read from its name in "%s". The Laravel real-time facades may not find their class.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private static function patchFacadeStub(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        $symbolReflector = $context->getSymbolReflector();

        $patchedContents = (string) preg_replace_callback(
            self::FACADE_IMPORT_REGEX,
            static function (array $matches) use ($prefix, $symbolReflector): string {
                $class = NameInString::resolve($matches['class']);

                return NamePrefix::isPrefixed($class, $prefix) || $symbolReflector->isClassExcluded($class)
                    ? $matches[0]
                    : $matches['start'].$prefix.'\\'.$class;
            },
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the import of the facade class in "%s". The Laravel real-time facades may not be loaded.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
