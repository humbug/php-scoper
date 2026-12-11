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

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use function preg_replace_callback;
use function rtrim;
use function sprintf;
use function str_contains;
use function strlen;

/**
 * Updates the string lengths and offsets that Symfony computed from the length
 * of its own class names, which the prefix makes longer:
 *
 * - The cast of a serialized `Definition` into a `ChildDefinition`.
 * - The extension alias read from a config builder class name.
 *
 * @internal
 */
final readonly class SymfonyClassNameLengthPatcher implements Patcher
{
    private const DEFINITION_NAMESPACE = 'Symfony\Component\DependencyInjection\\';
    private const DEFINITION_CLASS = self::DEFINITION_NAMESPACE.'Definition';
    private const CONFIG_BUILDER_NAMESPACE = 'Symfony\Config\\';

    private const DEFINITION_LENGTH_REGEX = <<<'REGEX'
        /(?<start>\$definition\s*=\s*\\?substr_replace\(\s*\$definition\s*,\s*')\d+(?<middle>'\s*,\s*2\s*,\s*)\d+(?<end>\s*\))/
        REGEX;

    private const DEFINITION_OFFSET_REGEX = <<<'REGEX'
        /(?<start>\$definition\s*=\s*\\?substr_replace\(\s*\$definition\s*,\s*'Child'\s*,\s*)\d+(?<end>\s*,\s*0\s*\))/
        REGEX;

    private const CONFIG_BUILDER_ALIAS_REGEX = <<<'REGEX'
        /(?<start>\\?substr\(\s*\$namespace\s*,\s*)\d+(?<end>\s*,\s*-6\s*\))/
        REGEX;

    private SymfonyFile $parentTrait;

    private SymfonyFile $resolveInstanceofConditionalsPass;

    private SymfonyFile $phpFileLoader;

    public function __construct()
    {
        $this->parentTrait = new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Loader/Configurator/Traits/ParentTrait.php');
        $this->resolveInstanceofConditionalsPass = new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Compiler/ResolveInstanceofConditionalsPass.php');
        $this->phpFileLoader = new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Loader/PhpFileLoader.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if ($this->parentTrait->matches($filePath)
            || $this->resolveInstanceofConditionalsPass->matches($filePath)
        ) {
            return self::patchDefinitionCast(
                $filePath,
                $prefix,
                $contents,
                $context,
            );
        }

        if ($this->phpFileLoader->matches($filePath)) {
            return self::patchConfigBuilderAlias(
                $filePath,
                $prefix,
                $contents,
                $context,
            );
        }

        return $contents;
    }

    private static function patchDefinitionCast(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        if (!str_contains($contents, 'serialize(')) {
            return $contents;
        }

        $definitionLength = self::getScopedNameLength(
            self::DEFINITION_CLASS,
            $prefix,
            $context->getSymbolReflector()->isClassExcluded(self::DEFINITION_CLASS),
        );
        $childDefinitionLength = $definitionLength + strlen('Child');
        $namespaceLength = $definitionLength - strlen('Definition');

        $patchedContents = self::replace(
            self::DEFINITION_LENGTH_REGEX,
            static fn (array $matches): string => $matches['start']
                .$childDefinitionLength
                .$matches['middle']
                .strlen((string) $definitionLength)
                .$matches['end'],
            $contents,
            $replacedLength,
        );
        $patchedContents = self::replace(
            self::DEFINITION_OFFSET_REGEX,
            static fn (array $matches): string => $matches['start']
                .(strlen('O:') + strlen((string) $childDefinitionLength) + strlen(':"') + $namespaceLength)
                .$matches['end'],
            $patchedContents,
            $replacedOffset,
        );

        if (!$replacedLength || !$replacedOffset) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the cast of a Definition into a ChildDefinition in "%s". The Symfony services that have a parent or an "_instanceof" condition may not be loaded correctly.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private static function patchConfigBuilderAlias(
        string $filePath,
        string $prefix,
        string $contents,
        ScopingContext $context,
    ): string {
        if (!str_contains($contents, 'ConfigBuilder')) {
            return $contents;
        }

        $configBuilderNamespaceLength = self::getScopedNameLength(
            self::CONFIG_BUILDER_NAMESPACE,
            $prefix,
            $context->getSymbolReflector()->isExcludedNamespace(rtrim(self::CONFIG_BUILDER_NAMESPACE, '\\')),
        );

        $patchedContents = self::replace(
            self::CONFIG_BUILDER_ALIAS_REGEX,
            static fn (array $matches): string => $matches['start']
                .$configBuilderNamespaceLength
                .$matches['end'],
            $contents,
            $replaced,
        );

        if (!$replaced) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find where the config builder class name is read in "%s". The Symfony config builders may not be loaded correctly.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private static function getScopedNameLength(
        string $name,
        string $prefix,
        bool $isExcluded,
    ): int {
        return $isExcluded
            ? strlen($name)
            : strlen($prefix) + strlen('\\') + strlen($name);
    }

    /**
     * @param callable(array<string, string>): string $replace
     *
     * @param-out bool $replaced
     */
    private static function replace(
        string $regex,
        callable $replace,
        string $contents,
        ?bool &$replaced,
    ): string {
        $patchedContents = (string) preg_replace_callback(
            $regex,
            $replace,
            $contents,
            count: $count,
        );

        $replaced = $count > 0;

        return $patchedContents;
    }
}
