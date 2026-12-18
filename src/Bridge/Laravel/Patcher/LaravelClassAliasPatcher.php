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
use function preg_replace_callback;
use function sprintf;
use function str_contains;
use function str_replace;
use function strlen;

/**
 * Makes the alias loader resolve a class alias under its prefixed name too:
 * the scoped code refers to `Prefix\Str` whereas the alias is registered, and
 * used by the code which is not scoped, as `Str`.
 *
 * @internal
 */
final readonly class LaravelClassAliasPatcher implements Patcher
{
    private const ALIAS_LOOKUP_REGEX = '/(?<indent>[ \t]*)if\s*\(\s*isset\(\s*\$this->aliases\[\s*\$alias\s*\]\s*\)\s*\)/';

    private const UNPREFIXED_ALIAS_VARIABLE = '$unprefixedAlias';

    private const PREFIXED_ALIAS_LOOKUP = <<<'PHP'
        {indent}$unprefixedAlias = \substr($alias, {prefixLength});

        {indent}if (! isset($this->aliases[$alias]) && \str_starts_with($alias, '{prefix}') && isset($this->aliases[$unprefixedAlias])) {
        {indent}    return \class_alias($this->aliases[$unprefixedAlias], $alias);
        {indent}}


        PHP;

    private LaravelFile $aliasLoader;

    public function __construct()
    {
        $this->aliasLoader = new LaravelFile(null, 'Foundation', 'AliasLoader.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->aliasLoader->matches($filePath)
            || str_contains($contents, self::UNPREFIXED_ALIAS_VARIABLE)
        ) {
            return $contents;
        }

        $patchedContents = (string) preg_replace_callback(
            self::ALIAS_LOOKUP_REGEX,
            static fn (array $matches): string => str_replace(
                ['{indent}', '{prefixLength}', '{prefix}'],
                [
                    $matches['indent'],
                    (string) strlen($prefix.'\\'),
                    str_replace('\\', '\\\\', $prefix.'\\'),
                ],
                self::PREFIXED_ALIAS_LOOKUP,
            ).$matches[0],
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find where the class aliases are loaded in "%s". The Laravel class aliases, e.g. "Str", may not be found by the scoped code.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
