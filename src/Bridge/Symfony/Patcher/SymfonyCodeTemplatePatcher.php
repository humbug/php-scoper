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
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use PhpToken;
use function preg_match as native_preg_match;
use function Safe\preg_replace_callback;
use function sprintf;
use function str_contains;
use function str_replace;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_ENCAPSED_AND_WHITESPACE;
use const T_END_HEREDOC;
use const T_START_HEREDOC;

/**
 * Prefixes the Symfony class names written in the code templates of the dumped
 * container and of the lazy proxies.
 *
 * @internal
 */
final readonly class SymfonyCodeTemplatePatcher implements Patcher
{
    private const FILE_PATTERN = <<<'REGEX'
        ~
            (?:^|/)
            (?:
                (?:
                    symfony/dependency-injection                        # package
                    | src/Symfony/Component/DependencyInjection         # monorepo
                )/Dumper/PhpDumper
                | (?:
                    symfony/var-exporter                                # package
                    | src/Symfony/Component/VarExporter                 # monorepo
                )/ProxyHelper
            )\.php$
        ~x
        REGEX;

    private const NAME_PATTERN = <<<'REGEX'
        /
            (?<![\w\\])                         # not inside a longer name
            (?<leadingSeparator>\\?)
            (?<name>
                Symfony
                (?<separator>\\{1,2})           # escaped or not
                \w+
                (?:\k<separator>\w+)*
            )
        /x
        REGEX;

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (1 !== native_preg_match(self::FILE_PATTERN, str_replace('\\', '/', $filePath))) {
            return $contents;
        }

        $isNowdoc = false;
        $containsNames = false;
        $patchedContents = '';

        foreach (PhpToken::tokenize($contents) as $token) {
            $isNowdoc = match ($token->id) {
                T_START_HEREDOC => str_contains($token->text, "'"),
                T_END_HEREDOC => false,
                default => $isNowdoc,
            };

            if (!$token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])
                || 1 !== native_preg_match(self::NAME_PATTERN, $token->text)
            ) {
                $patchedContents .= $token->text;

                continue;
            }

            $containsNames = true;
            $patchedContents .= self::prefixNames(
                $token->text,
                $prefix,
                $isNowdoc ? '\\' : '\\\\',
                $context->getSymbolReflector(),
            );
        }

        if (!$containsNames) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the Symfony class names to prefix in the code templates of "%s". The code generated from them may use unprefixed Symfony class names.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private static function prefixNames(
        string $string,
        string $prefix,
        string $backslash,
        SymbolReflector $symbolReflector,
    ): string {
        /** @var string $prefixedString */
        $prefixedString = preg_replace_callback(
            self::NAME_PATTERN,
            static fn (array $matches): string => $symbolReflector->isClassExcluded(
                str_replace($matches['separator'], '\\', $matches['name']),
            )
                ? $matches[0]
                : str_replace('\\', $backslash, $matches['leadingSeparator'].$prefix).$matches['separator'].$matches['name'],
            $string,
        );

        return $prefixedString;
    }
}
