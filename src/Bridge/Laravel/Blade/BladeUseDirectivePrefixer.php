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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

use function array_map;
use function explode;
use function preg_match;
use function strlen;
use function strrchr;
use function strtolower;
use function substr;
use function trim;
use const PREG_UNMATCHED_AS_NULL;

/**
 * Prefixes the symbol imported by the `@use` directive, of which the arguments
 * are not PHP code: `@use('App\Models\Post', 'Alias')`,
 * `@use('App\Models\{Post, User}')`, `@use('function App\format')`.
 *
 * @internal
 */
final readonly class BladeUseDirectivePrefixer
{
    private const ARGUMENTS_REGEX = '/^(?<before>\(\s*[\'"]?\s*(?:(?<modifier>function|const)\s+)?)(?<name>\\\?[A-Za-z_]\w*(?:\\\[A-Za-z_]\w*)*)(?:(?<group>\\\{[^{}]*})|\s*[\'"]?\s*,\s*[\'"]?\s*(?<alias>\w+))?/';

    public function __construct(
        private BladeSymbolPrefixer $symbolPrefixer,
    ) {
    }

    /**
     * @param string $arguments Arguments of the directive, parentheses included
     */
    public function prefix(string $arguments): string
    {
        if (1 !== preg_match(self::ARGUMENTS_REGEX, $arguments, $matches, PREG_UNMATCHED_AS_NULL)) {
            return $arguments;
        }

        $name = $matches['name'];
        $kind = self::getKind($matches['modifier']);

        $prefixedName = null === $matches['group']
            ? $this->symbolPrefixer->prefix($name, $kind)
            : $this->symbolPrefixer->prefixGroupNamespace(
                $name,
                array_map(
                    static fn (array $member) => [$member[0], $member[2]],
                    self::parseGroup($matches['group'], $kind),
                ),
            );

        return $matches['before'].$prefixedName.substr($arguments, strlen($matches['before'].$name));
    }

    /**
     * @param string $arguments Arguments of the directive, parentheses included
     *
     * @return list<string> Lower-cased names under which classes and namespaces are imported
     */
    public static function findImportedAliases(string $arguments): array
    {
        if (1 !== preg_match(self::ARGUMENTS_REGEX, $arguments, $matches, PREG_UNMATCHED_AS_NULL)) {
            return [];
        }

        $kind = self::getKind($matches['modifier']);
        $aliases = [];

        $imports = null === $matches['group']
            ? [[$matches['name'], $matches['alias'], $kind]]
            : self::parseGroup($matches['group'], $kind);

        foreach ($imports as [$name, $alias, $importKind]) {
            if (SymbolKind::ClassLike === $importKind) {
                $aliases[] = strtolower($alias ?? self::getShortName($name));
            }
        }

        return $aliases;
    }

    /**
     * @param string $group E.g. "\{Post, User as Author, function format}"
     *
     * @return list<array{string, string|null, SymbolKind}> Name, alias and kind of each import
     */
    private static function parseGroup(string $group, SymbolKind $defaultKind): array
    {
        $members = [];

        foreach (explode(',', trim($group, '\{}')) as $member) {
            if (1 !== preg_match('/^\s*(?:(?<modifier>function|const)\s+)?(?<name>[\w\\\]+)(?:\s+as\s+(?<alias>\w+))?\s*$/i', $member, $matches, PREG_UNMATCHED_AS_NULL)) {
                continue;
            }

            $members[] = [
                $matches['name'],
                $matches['alias'],
                null === $matches['modifier'] ? $defaultKind : self::getKind($matches['modifier']),
            ];
        }

        return $members;
    }

    private static function getKind(?string $modifier): SymbolKind
    {
        return match (strtolower($modifier ?? '')) {
            'function' => SymbolKind::Function,
            'const' => SymbolKind::Constant,
            default => SymbolKind::ClassLike,
        };
    }

    private static function getShortName(string $name): string
    {
        $shortName = strrchr($name, '\\');

        return false === $shortName ? $name : substr($shortName, 1);
    }
}
