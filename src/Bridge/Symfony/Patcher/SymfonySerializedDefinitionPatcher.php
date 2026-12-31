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
use function preg_match as native_preg_match;
use function Safe\preg_replace_callback_array;
use function sprintf;
use function str_contains;
use function str_replace;
use function strlen;

/**
 * Updates the names, lengths and offsets that the Symfony DependencyInjection
 * component hardcodes to inspect a serialized `Definition` or to cast it into a
 * `ChildDefinition`.
 *
 * @internal
 */
final readonly class SymfonySerializedDefinitionPatcher implements Patcher
{
    private const FILE_PATTERN = <<<'REGEX'
        ~
            (?:^|/)
            (?:
                symfony/dependency-injection                        # package
                | src/Symfony/Component/DependencyInjection         # monorepo
            )/
            (?:
                Compiler/ResolveInstanceofConditionalsPass
                | Loader/Configurator/Traits/ParentTrait
                | Loader/FileLoader
            )\.php$
        ~x
        REGEX;

    private const DEFINITION_NAMESPACE = 'Symfony\Component\DependencyInjection\\';
    private const DEFINITION_CLASS = self::DEFINITION_NAMESPACE.'Definition';

    private const CAST_LENGTH_PATTERN = <<<'REGEX'
        /
            (?<start>
                \$definition\s*=\s*
                \\?substr_replace\(\s*
                \$definition\s*,\s*'
            )
            \d+                             # length of the ChildDefinition name
            (?<middle>'\s*,\s*2\s*,\s*)     # offset of the length of the name
            \d+                             # number of digits of the length of the Definition name
            (?<end>\s*\))
        /x
        REGEX;

    private const CAST_OFFSET_PATTERN = <<<'REGEX'
        /
            (?<start>
                \$definition\s*=\s*
                \\?substr_replace\(\s*
                \$definition\s*,\s*
                'Child'\s*,\s*
            )
            \d+                     # offset of the short name of the class
            (?<end>\s*,\s*0\s*\))
        /x
        REGEX;

    private const SERIALIZED_NAME_PATTERN = <<<'REGEX'
        /
            O:\d+:                  # length of the name
            "(?<name>
                Symfony\\Component\\DependencyInjection\\
                (?:Child)?Definition
            )"
        /x
        REGEX;

    private const MINIMUM_REPLACEMENT_COUNT = 2;

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (1 !== native_preg_match(self::FILE_PATTERN, str_replace('\\', '/', $filePath))
            || !str_contains($contents, 'serialize(')
        ) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();
        $scopeName = static fn (string $name): string => $symbolReflector->isClassExcluded($name)
            ? $name
            : $prefix.'\\'.$name;

        $definitionLength = strlen($scopeName(self::DEFINITION_CLASS));
        $childDefinitionLength = $definitionLength + strlen('Child');
        $shortNameOffset = strlen(sprintf('O:%d:"', $childDefinitionLength)) + $definitionLength - strlen('Definition');

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback_array(
            [
                self::CAST_LENGTH_PATTERN => static fn (array $matches): string => $matches['start']
                    .$childDefinitionLength
                    .$matches['middle']
                    .strlen((string) $definitionLength)
                    .$matches['end'],
                self::CAST_OFFSET_PATTERN => static fn (array $matches): string => $matches['start']
                    .$shortNameOffset
                    .$matches['end'],
                self::SERIALIZED_NAME_PATTERN => static function (array $matches) use ($scopeName): string {
                    $scopedName = $scopeName($matches['name']);

                    return sprintf('O:%d:"%s"', strlen($scopedName), $scopedName);
                },
            ],
            $contents,
            count: $count,
        );

        if ($count < self::MINIMUM_REPLACEMENT_COUNT) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find where "%s" handles a serialized Definition. The Symfony services that have a parent or an "_instanceof" condition, or that are loaded from a directory, may not be loaded correctly.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
