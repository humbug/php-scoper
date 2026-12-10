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

namespace Humbug\PhpScoper\PhpParser\Traverser;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser as PhpParserNodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use function Humbug\PhpScoper\create_parser;

/**
 * @internal
 */
#[CoversClass(CloningNodeTraverser::class)]
final class CloningNodeTraverserTest extends TestCase
{
    private const CODE = <<<'PHP'
        <?php

        namespace Acme;

        use Foo\Bar;

        new Bar();
        PHP;

    public function test_it_traverses_a_clone_of_the_nodes(): void
    {
        $originalNodes = self::parse(self::CODE);
        $expectedNodes = self::parse(self::CODE);

        $traverser = new CloningNodeTraverser(new PhpParserNodeTraverser());
        $traverser->addVisitor(
            new class extends NodeVisitorAbstract {
                public function leaveNode(Node $node): ?Node
                {
                    return $node instanceof Name
                        ? new Name('Prefixed\\'.$node->toString())
                        : null;
                }
            },
        );

        $traversedNodes = $traverser->traverse($originalNodes);

        self::assertEquals($expectedNodes, $originalNodes);
        self::assertNotEquals($expectedNodes, $traversedNodes);
    }

    /**
     * @return Node[]
     */
    private static function parse(string $code): array
    {
        return create_parser()->parse($code) ?? [];
    }
}
