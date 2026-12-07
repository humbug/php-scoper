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

namespace Humbug\PhpScoper\PhpParser\Node;

use PhpParser\Node\Name;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(NodeAttributes::class)]
final class NodeAttributesTest extends TestCase
{
    public function test_it_copies_the_attributes_without_the_original_node(): void
    {
        $node = new Name(
            'Acme\Foo',
            [
                'startLine' => 3,
                'endLine' => 3,
                'origNode' => new Name('Acme\Foo'),
            ],
        );

        $expected = [
            'startLine' => 3,
            'endLine' => 3,
            'origNode' => null,
        ];

        $actual = NodeAttributes::copyWithoutOriginalNode($node);

        self::assertSame($expected, $actual);
        self::assertInstanceOf(Name::class, $node->getAttribute('origNode'));
    }
}
