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

namespace Humbug\PhpScoper\PhpParser\NodeVisitor;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;

/**
 * @private
 */
final class MismatchingOriginalNodeRemover extends NodeVisitorAbstract
{
    public function leaveNode(Node $node): null
    {
        $originalNode = $node->getAttribute('origNode');

        if ($originalNode instanceof Node && $originalNode::class !== $node::class) {
            // Tested by the specs, see CONTRIBUTING.md#mutation-testing.
            // @infection-ignore MethodCallRemoval
            $node->setAttribute('origNode', null);
        }

        return null;
    }
}
