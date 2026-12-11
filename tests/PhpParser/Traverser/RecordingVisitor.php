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

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeVisitor;
use function is_string;
use function sprintf;

abstract class RecordingVisitor implements NodeVisitor
{
    /**
     * @param null|Closure(Node): ?Node $enterNode
     * @param null|Closure(Node): ?Node $leaveNode
     */
    public function __construct(
        private readonly string $name,
        private readonly CallLog $log,
        private readonly ?Closure $enterNode = null,
        private readonly ?Closure $leaveNode = null,
    ) {
    }

    /**
     * @return non-empty-list<class-string<Node>>
     */
    public static function getEnterNodeTypes(): array
    {
        return [Node::class];
    }

    public function beforeTraverse(array $nodes): ?array
    {
        $this->log->add(
            sprintf(
                '%s::beforeTraverse',
                $this->name,
            ),
        );

        return null;
    }

    public function enterNode(Node $node): ?Node
    {
        $this->log->add(
            sprintf(
                '%s::enterNode(%s)',
                $this->name,
                self::describe($node),
            ),
        );

        return null === $this->enterNode ? null : ($this->enterNode)($node);
    }

    public function leaveNode(Node $node): ?Node
    {
        $this->log->add(
            sprintf(
                '%s::leaveNode(%s)',
                $this->name,
                self::describe($node),
            ),
        );

        return null === $this->leaveNode ? null : ($this->leaveNode)($node);
    }

    public function afterTraverse(array $nodes): ?array
    {
        $this->log->add(
            sprintf(
                '%s::afterTraverse',
                $this->name,
            ),
        );

        return null;
    }

    private static function describe(Node $node): string
    {
        return $node instanceof Variable && is_string($node->name)
            ? sprintf(
                '%s:%s',
                $node->getType(),
                $node->name,
            )
            : $node->getType();
    }
}
