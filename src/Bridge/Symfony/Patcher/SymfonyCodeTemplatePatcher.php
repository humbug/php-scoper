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
use function array_map;
use function explode;
use function implode;
use function ltrim;
use function preg_match;
use function preg_quote;
use function preg_replace_callback;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function str_replace;
use function str_starts_with;
use function strlen;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_ENCAPSED_AND_WHITESPACE;
use const T_END_HEREDOC;
use const T_START_HEREDOC;

/**
 * Prefixes the Symfony class names written in the strings of the Symfony files
 * that generate or inspect PHP code, e.g. the code templates of the
 * PhpDumper. The length of a serialized object header (`O:48:"Symfony\…"`) is
 * updated with the name.
 *
 * @internal
 */
final readonly class SymfonyCodeTemplatePatcher implements Patcher
{
    private const NAME_REGEX = <<<'REGEX'
        /
        (?:(?<serializedHeader>O:(?<serializedLength>\d+):")|(?<namespaceKeyword>\bnamespace\s+))?
        (?<![\w\\])
        (?<leadingSeparator>\\{0,2})
        (?<name>Symfony(?<separator>\\{1,4})(?:\w+\k<separator>?)*)
        /x
        REGEX;

    /**
     * @var list<array{SymfonyFile, string|null}>
     */
    private array $files;

    public function __construct()
    {
        $this->files = [
            [new SymfonyFile('cache', 'Component/Cache', 'Adapter/PhpFilesAdapter.php'), null],
            [new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Compiler/PhpConfigReferenceDumpPass.php'), null],
            [new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Dumper/PhpDumper.php'), null],
            [new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Loader/FileLoader.php'), 'serialize('],
            [new SymfonyFile('dependency-injection', 'Component/DependencyInjection', 'Loader/PhpFileLoader.php'), 'ConfigBuilder'],
            [new SymfonyFile('error-handler', 'Component/ErrorHandler', 'DebugClassLoader.php'), null],
            [new SymfonyFile('expression-language', 'Component/ExpressionLanguage', 'Node/Node.php'), null],
            [new SymfonyFile('framework-bundle', 'Bundle/FrameworkBundle', 'DependencyInjection/Compiler/PhpConfigReferenceDumpPass.php'), null],
            [new SymfonyFile('framework-bundle', 'Bundle/FrameworkBundle', 'Resources/config/validator.php'), null],
            [new SymfonyFile('http-kernel', 'Component/HttpKernel', 'HttpKernelBrowser.php'), null],
            [new SymfonyFile('messenger', 'Component/Messenger', 'Transport/Serialization/PhpSerializer.php'), 'O:36:'],
            [new SymfonyFile('security-bundle', 'Bundle/SecurityBundle', 'DependencyInjection/MainConfiguration.php'), 'required_badges'],
            [new SymfonyFile('translation', 'Component/Translation', 'Translator.php'), null],
            [new SymfonyFile('validator', 'Component/Validator', 'Mapping/Loader/AbstractLoader.php'), null],
            [new SymfonyFile('validator', 'Component/Validator', 'Resources/config/validator.php'), null],
            [new SymfonyFile('var-exporter', 'Component/VarExporter', 'ProxyHelper.php'), null],
        ];
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        $requiredContents = $this->findRequiredContents($filePath);

        if (false === $requiredContents) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();
        $patchedTokens = [];
        $inNowdoc = false;
        $nameCount = 0;

        foreach (PhpToken::tokenize($contents) as $token) {
            if (T_START_HEREDOC === $token->id) {
                $inNowdoc = str_contains($token->text, "'");
            } elseif (T_END_HEREDOC === $token->id) {
                $inNowdoc = false;
            }

            $patchedTokens[] = match ($token->id) {
                T_CONSTANT_ENCAPSED_STRING => self::prefixNames(
                    $token->text,
                    $prefix,
                    !str_starts_with(ltrim($token->text, 'bB'), "'"),
                    $symbolReflector,
                    $nameCount,
                ),
                T_ENCAPSED_AND_WHITESPACE => self::prefixNames(
                    $token->text,
                    $prefix,
                    !$inNowdoc,
                    $symbolReflector,
                    $nameCount,
                ),
                default => $token->text,
            };
        }

        if (0 === $nameCount
            && (null === $requiredContents || str_contains($contents, $requiredContents))
            && !self::containsPrefixedNames($contents, $prefix)
        ) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the Symfony class names to prefix in "%s". The code generated or inspected by this file may use unprefixed Symfony class names.',
                    $filePath,
                ),
            );
        }

        return implode('', $patchedTokens);
    }

    private function findRequiredContents(string $filePath): string|false|null
    {
        foreach ($this->files as [$file, $requiredContents]) {
            if ($file->matches($filePath)) {
                return $requiredContents;
            }
        }

        return false;
    }

    private static function containsPrefixedNames(string $contents, string $prefix): bool
    {
        $prefixRegex = implode(
            '\\\{1,4}',
            array_map(
                static fn (string $part): string => preg_quote($part, '/'),
                explode('\\', $prefix),
            ),
        );

        return 1 === preg_match('/'.$prefixRegex.'\\\{1,4}Symfony\\\{1,4}\w/', $contents);
    }

    private static function prefixNames(
        string $string,
        string $prefix,
        bool $interpretsEscapeSequences,
        SymbolReflector $symbolReflector,
        int &$nameCount,
    ): string {
        return (string) preg_replace_callback(
            self::NAME_REGEX,
            static function (array $matches) use ($prefix, $interpretsEscapeSequences, $symbolReflector, &$nameCount): string {
                ++$nameCount;

                $separator = $matches['separator'];
                $isNamespace = '' !== $matches['namespaceKeyword']
                    || str_ends_with($matches['name'], $separator);
                $name = rtrim(str_replace($separator, '\\', $matches['name']), '\\');

                $isExcluded = $isNamespace
                    ? $symbolReflector->isExcludedNamespace($name)
                    : $symbolReflector->isClassExcluded($name);

                if ($isExcluded) {
                    return $matches[0];
                }

                $prefixSeparator = $interpretsEscapeSequences && '\\' === $separator ? '\\\\' : $separator;
                $escapedPrefix = str_replace('\\', $prefixSeparator, $prefix);
                $serializedHeader = '' === $matches['serializedHeader']
                    ? ''
                    : 'O:'.((int) $matches['serializedLength'] + strlen($prefix) + 1).':"';

                return $serializedHeader
                    .$matches['namespaceKeyword']
                    .$matches['leadingSeparator']
                    .$escapedPrefix
                    .$separator
                    .$matches['name'];
            },
            $string,
        );
    }
}
