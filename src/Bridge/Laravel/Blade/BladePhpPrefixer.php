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

use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\Bridge\Laravel\Quoting;
use PhpToken;
use function array_pop;
use function array_shift;
use function count;
use function end;
use function explode;
use function implode;
use function in_array;
use function preg_match;
use function strrchr;
use function strtolower;
use function substr;
use const PREG_UNMATCHED_AS_NULL;
use const T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG;
use const T_AS;
use const T_ATTRIBUTE;
use const T_CLOSE_TAG;
use const T_COMMENT;
use const T_CONST;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_DOC_COMMENT;
use const T_DOUBLE_COLON;
use const T_ELLIPSIS;
use const T_EXTENDS;
use const T_FUNCTION;
use const T_IMPLEMENTS;
use const T_INSTANCEOF;
use const T_INSTEADOF;
use const T_NAME_FULLY_QUALIFIED;
use const T_NAME_QUALIFIED;
use const T_NAMESPACE;
use const T_NEW;
use const T_NS_SEPARATOR;
use const T_NULLSAFE_OBJECT_OPERATOR;
use const T_OBJECT_OPERATOR;
use const T_STRING;
use const T_USE;
use const T_VARIABLE;
use const T_WHITESPACE;

/**
 * Prefixes the names found in the tokens of a piece of PHP code of a Blade
 * template, leaving every other character as it is. A compiled view has no
 * namespace: a qualified name is relative to the global namespace unless it
 * starts with an imported alias.
 *
 * The string literals which have the form of a namespaced class name are
 * prefixed like the PHP scoper does, except the ones which are concatenated or
 * passed to a function or a method formatting a date.
 *
 * @internal
 */
final readonly class BladePhpPrefixer
{
    private const NAME_TOKENS = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];

    private const CLASS_LIKE_STRING_REGEX = '/^(?<name>'.QuotedName::QUALIFIED_NAME_REGEX.')(?<member>::\w+)?$/';

    private const DATE_FORMATTERS = [
        'createfromformat',
        'date',
        'date_create',
        'date_create_from_format',
        'date_create_immutable',
        'date_create_immutable_from_format',
        'date_format',
        'date_parse_from_format',
        'format',
        'gmdate',
        'isoformat',
        'translatedformat',
    ];

    public function __construct(
        private BladeSymbolPrefixer $symbolPrefixer,
    ) {
    }

    /**
     * @param bool         $tagged          Whether the code starts with a PHP opening tag
     * @param list<string> $importedAliases Lower-cased names under which classes and namespaces are imported in the template
     */
    public function prefix(string $code, bool $tagged, array $importedAliases): string
    {
        return $this->process($code, $tagged, $importedAliases)[0];
    }

    /**
     * @param bool $tagged Whether the code starts with a PHP opening tag
     *
     * @return list<string> Lower-cased names under which the code imports classes and namespaces
     */
    public function findImportedAliases(string $code, bool $tagged): array
    {
        return $this->process($code, $tagged, [])[1];
    }

    /**
     * @param list<string> $importedAliases
     *
     * @return array{string, list<string>} Prefixed code and imported aliases
     */
    private function process(string $code, bool $tagged, array $importedAliases): array
    {
        $tokens = PhpToken::tokenize($tagged ? $code : '<?php '.$code);

        if (!$tagged) {
            array_shift($tokens);
        }

        $texts = [];
        $significantIndexes = [];

        foreach ($tokens as $index => $token) {
            $texts[] = $token->text;

            if (!$token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                $significantIndexes[] = $index;
            }
        }

        if (implode('', $texts) !== $code) {
            return [$code, []];
        }

        $aliases = [];
        $callees = [];
        $position = 0;
        $significantCount = count($significantIndexes);

        while ($position < $significantCount) {
            $index = $significantIndexes[$position];
            $token = $tokens[$index];
            $previous = $tokens[$significantIndexes[$position - 1] ?? -1] ?? null;
            $next = $tokens[$significantIndexes[$position + 1] ?? -1] ?? null;

            if ($token->is(T_USE) && '(' !== $next?->text) {
                $position = $this->processImport($tokens, $significantIndexes, $position + 1, $texts, $aliases);

                continue;
            }

            if ('(' === $token->text) {
                $callees[] = true === $previous?->is(self::NAME_TOKENS)
                    ? strtolower(self::getShortName($previous->text))
                    : null;
            } elseif (')' === $token->text) {
                array_pop($callees);
            } elseif ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
                $texts[$index] = $this->prefixName($token, $previous, $next, $importedAliases);
            } elseif ($token->is(T_CONSTANT_ENCAPSED_STRING)
                && '.' !== $previous?->text
                && '.' !== $next?->text
                && !in_array(end($callees), self::DATE_FORMATTERS, true)
            ) {
                $texts[$index] = $this->prefixString($token->text);
            }

            ++$position;
        }

        return [implode('', $texts), $aliases];
    }

    /**
     * @param array<int, PhpToken> $tokens
     * @param list<int>            $significantIndexes
     * @param int                  $position           Position of the token following the "use" keyword
     * @param array<int, string>   $texts
     * @param list<string>         $aliases
     *
     * @return int Position of the token following the statement
     */
    private function processImport(
        array $tokens,
        array $significantIndexes,
        int $position,
        array &$texts,
        array &$aliases,
    ): int {
        $kind = SymbolKind::ClassLike;
        $memberKind = $kind;
        $groupIndex = null;
        $inGroup = false;
        $members = [];
        $isNameExpected = true;
        $significantCount = count($significantIndexes);

        for (; $position < $significantCount; ++$position) {
            $index = $significantIndexes[$position];
            $token = $tokens[$index];
            $next = $tokens[$significantIndexes[$position + 1] ?? -1] ?? null;

            if (';' === $token->text || $token->is(T_CLOSE_TAG)) {
                break;
            }

            if ($token->is([T_FUNCTION, T_CONST])) {
                $memberKind = $token->is(T_FUNCTION) ? SymbolKind::Function : SymbolKind::Constant;
                $kind = $inGroup ? $kind : $memberKind;
            } elseif (',' === $token->text) {
                $isNameExpected = true;
                $memberKind = $kind;
            } elseif ('{' === $token->text) {
                $inGroup = true;
                $isNameExpected = true;
            } elseif ('}' === $token->text) {
                if (null !== $groupIndex) {
                    $texts[$groupIndex] = $this->symbolPrefixer->prefixGroupNamespace($texts[$groupIndex], $members);
                }

                $inGroup = false;
                $groupIndex = null;
                $members = [];
            } elseif ($token->is(T_AS) && true === $next?->is(T_STRING)) {
                if (SymbolKind::ClassLike === $memberKind) {
                    array_pop($aliases);
                    $aliases[] = strtolower($next->text);
                }

                ++$position;
            } elseif ($isNameExpected && $token->is(self::NAME_TOKENS)) {
                $isNameExpected = false;

                if (true === $next?->is(T_NS_SEPARATOR)) {
                    $groupIndex = $index;

                    continue;
                }

                if ($inGroup) {
                    $members[] = [$token->text, $memberKind];
                } else {
                    $texts[$index] = $this->symbolPrefixer->prefix($token->text, $kind);
                }

                if (SymbolKind::ClassLike === $memberKind) {
                    $aliases[] = strtolower(self::getShortName($token->text));
                }
            }
        }

        return $position + 1;
    }

    /**
     * @param list<string> $importedAliases
     */
    private function prefixName(
        PhpToken $name,
        ?PhpToken $previous,
        ?PhpToken $next,
        array $importedAliases,
    ): string {
        if (true === $previous?->is([T_NAMESPACE, T_FUNCTION, T_CONST, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON])
            || (
                $name->is(T_NAME_QUALIFIED)
                && in_array(strtolower(explode('\\', $name->text)[0]), $importedAliases, true)
            )
        ) {
            return $name->text;
        }

        $isClassLike = true === $previous?->is([T_NEW, T_INSTANCEOF, T_EXTENDS, T_IMPLEMENTS, T_INSTEADOF, T_ATTRIBUTE])
            || true === $next?->is([T_DOUBLE_COLON, T_VARIABLE, T_ELLIPSIS, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG]);

        return $this->symbolPrefixer->prefix(
            $name->text,
            match (true) {
                $isClassLike => SymbolKind::ClassLike,
                '(' === $next?->text => SymbolKind::Function,
                default => SymbolKind::Constant,
            },
        );
    }

    private function prefixString(string $literal): string
    {
        $quote = $literal[0];
        $quoting = match ($quote) {
            "'" => Quoting::SingleQuoted,
            '"' => Quoting::Interpolated,
            default => null,
        };

        if (null === $quoting
            || 1 !== preg_match(self::CLASS_LIKE_STRING_REGEX, substr($literal, 1, -1), $matches, PREG_UNMATCHED_AS_NULL)
            || (Quoting::Interpolated === $quoting && 1 === preg_match('/(?<!\\\)\\\[a-z0-9]/', $matches['name']))
        ) {
            return $literal;
        }

        return $quote
            .$this->symbolPrefixer->prefixQuoted(
                $matches['name'],
                null === $matches['member'] ? SymbolKind::ClassLikeString : SymbolKind::ClassLike,
                $quoting,
            )
            .$matches['member']
            .$quote;
    }

    private static function getShortName(string $name): string
    {
        $shortName = strrchr($name, '\\');

        return false === $shortName ? $name : substr($shortName, 1);
    }
}
