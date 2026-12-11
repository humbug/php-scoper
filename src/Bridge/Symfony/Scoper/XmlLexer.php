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

use Generator;
use Humbug\PhpScoper\NotInstantiable;
use function html_entity_decode;
use function preg_match as native_preg_match;
use function preg_match_all as native_preg_match_all;
use function strlen;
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
                <!--.*?(?:-->|\z)
                | <!\[CDATA\[(?<cdata>.*?)(?:\]\]>|\z)
                | <\?.*?(?:\?>|\z)
                | <!(?:[^\[>]++|\[[^\]]*+\]?)*+>?
                | <\/?[^\s\/>"'=]++(?<attributes>(?:"[^"]*+"|'[^']*+'|[^"'>])*+)>?
                | (?<text>[^<]++|<)
            )
        /sx
        REGEX;

    private const ATTRIBUTE_VALUE_PATTERN = <<<'REGEX'
        /
            =\s*+
            (?<quote>["'])
            (?<value>(?:(?!\k<quote>).)*+)
            \k<quote>
        /sx
        REGEX;

    private const ENTITY_PATTERN = '&(?:#[0-9]++|#x[0-9a-fA-F]++|[a-zA-Z][a-zA-Z0-9]*+);';

    /**
     * @return Generator<TextView>
     */
    public static function lex(string $contents): Generator
    {
        $position = 0;

        while (1 === native_preg_match(self::NODE_PATTERN, $contents, $node, PREG_OFFSET_CAPTURE, $position)) {
            $position += strlen($node[0][0]);

            if (isset($node['text'])) {
                yield self::createDecodedView($contents, ...$node['text']);
            } elseif (isset($node['attributes'])) {
                [$attributes, $attributesOffset] = $node['attributes'];

                native_preg_match_all(
                    self::ATTRIBUTE_VALUE_PATTERN,
                    $attributes,
                    $values,
                    PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
                );

                foreach ($values as $value) {
                    [$attributeValue, $valueOffset] = $value['value'];

                    yield self::createDecodedView($contents, $attributeValue, $attributesOffset + $valueOffset);
                }
            } elseif (isset($node['cdata'])) {
                [$cdata, $cdataOffset] = $node['cdata'];

                yield TextView::create($contents, $cdataOffset, $cdataOffset + strlen($cdata));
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
