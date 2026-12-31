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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use Humbug\PhpScoper\NotInstantiable;
use function html_entity_decode;
use function preg_match as native_preg_match;
use function Safe\preg_match_all;
use function strlen;
use function strpos;
use const ENT_QUOTES;
use const ENT_XML1;
use const PREG_OFFSET_CAPTURE;
use const PREG_SET_ORDER;

/**
 * Splits an XML file into the texts that may hold a name: the text nodes, the
 * CDATA sections and the attribute values. The entities are decoded.
 *
 * @internal
 */
final class XmlLexer
{
    use NotInstantiable;

    private const NODE_PATTERN = <<<'REGEX'
        /\G
            (?:
                (?<sectionStart><!--|<!\[CDATA\[|<\?)   # comment, CDATA section or processing instruction
                | <!(?:                                 # doctype
                    [^\[>]++
                    | \[[^\]]*+\]?                      # internal subset
                )*+>?
                | <\/?[^\s\/>"'=]++                     # name of an opening or closing tag
                    (?<attributes>
                        (?:
                            "[^"]*+"                    # double-quoted value
                            | '[^']*+'                  # single-quoted value
                            | [^"'>]++                  # attribute names, equal signs and spaces
                        )*+
                    )
                    >?
                | (?<text>
                    [^<]++
                    | <                                 # start of a malformed node
                )
            )
        /x
        REGEX;

    private const SECTION_ENDS = [
        '<!--' => '-->',
        '<![CDATA[' => ']]>',
        '<?' => '?>',
    ];

    private const ATTRIBUTE_VALUE_PATTERN = <<<'REGEX'
        /
            =\s*+
            (?|                         # both quote styles capture the same group
                "(?<value>[^"]*+)"
                | '(?<value>[^']*+)'
            )
        /x
        REGEX;

    private const ENTITY_PATTERN = <<<'REGEX'
        /(
            &
            (?:
                \#[0-9]++                       # decimal character reference
                | \#x[0-9a-fA-F]++              # hexadecimal character reference
                | [a-zA-Z][a-zA-Z0-9]*+         # named entity
            )
            ;
        )/x
        REGEX;

    /**
     * @return iterable<TextView>
     */
    public static function lex(string $contents): iterable
    {
        $position = 0;

        while (1 === native_preg_match(self::NODE_PATTERN, $contents, $node, PREG_OFFSET_CAPTURE, $position)) {
            $position = $node[0][1] + strlen($node[0][0]);

            if (isset($node['text'])) {
                yield self::createDecodedView($contents, ...$node['text']);
            } elseif (isset($node['attributes'])) {
                [$attributes, $attributesOffset] = $node['attributes'];

                preg_match_all(
                    self::ATTRIBUTE_VALUE_PATTERN,
                    $attributes,
                    $values,
                    PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
                );

                /** @var list<array{value: array{string, int}}> $values */
                foreach ($values as $value) {
                    [$attributeValue, $valueOffset] = $value['value'];

                    yield self::createDecodedView($contents, $attributeValue, $attributesOffset + $valueOffset);
                }
            } elseif (isset($node['sectionStart'])) {
                $sectionStart = $node['sectionStart'][0];
                $sectionEnd = self::SECTION_ENDS[$sectionStart];
                $textStart = $position;
                $textEnd = strpos($contents, $sectionEnd, $textStart);

                if (false === $textEnd) {
                    $textEnd = strlen($contents);
                }

                if ('<![CDATA[' === $sectionStart) {
                    yield TextView::create($contents, $textStart, $textEnd);
                }

                $position = $textEnd + strlen($sectionEnd);
            }
        }
    }

    private static function createDecodedView(string $contents, string $value, int $offset): TextView
    {
        return TextView::create($contents, $offset, $offset + strlen($value))
            ->decode(
                self::ENTITY_PATTERN,
                static fn (string $entity) => html_entity_decode($entity, ENT_QUOTES | ENT_XML1, 'UTF-8'),
            );
    }
}
