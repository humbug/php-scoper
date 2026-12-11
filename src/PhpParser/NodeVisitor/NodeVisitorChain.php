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

use Humbug\PhpScoper\PhpParser\Framework\AfterTraverseVisitor;
use Humbug\PhpScoper\PhpParser\Framework\BeforeTraverseVisitor;
use Humbug\PhpScoper\PhpParser\Framework\EnterNodeVisitor;
use Humbug\PhpScoper\PhpParser\Framework\LeaveNodeVisitor;
use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\NodeVisitor;
use function array_reverse;
use function sprintf;

/**
 * @private
 */
final readonly class NodeVisitorChain implements NodeVisitor
{
    /**
     * @param list<BeforeTraverseVisitor> $beforeTraverseVisitors
     * @param list<EnterNodeVisitor>      $enterNodeVisitors
     * @param list<LeaveNodeVisitor>      $reversedLeaveNodeVisitors
     * @param list<AfterTraverseVisitor>  $reversedAfterTraverseVisitors
     */
    public function __construct(
        private array $beforeTraverseVisitors,
        private array $enterNodeVisitors,
        private array $reversedLeaveNodeVisitors,
        private array $reversedAfterTraverseVisitors,
    ) {
    }

    /**
     * @param array<NodeVisitor> $visitors
     */
    public static function create(array $visitors): self
    {
        $beforeTraverseVisitors = [];
        $enterNodeVisitors = [];
        $leaveNodeVisitors = [];
        $afterTraverseVisitors = [];

        foreach ($visitors as $visitor) {
            self::assertImplementsAVisitorInterface($visitor);

            if ($visitor instanceof BeforeTraverseVisitor) {
                $beforeTraverseVisitors[] = $visitor;
            }

            if ($visitor instanceof EnterNodeVisitor) {
                $enterNodeVisitors[] = $visitor;
            }

            if ($visitor instanceof LeaveNodeVisitor) {
                $leaveNodeVisitors[] = $visitor;
            }

            if ($visitor instanceof AfterTraverseVisitor) {
                $afterTraverseVisitors[] = $visitor;
            }
        }

        return new self(
            $beforeTraverseVisitors,
            $enterNodeVisitors,
            array_reverse($leaveNodeVisitors),
            array_reverse($afterTraverseVisitors),
        );
    }

    public function beforeTraverse(array $nodes): array
    {
        foreach ($this->beforeTraverseVisitors as $visitor) {
            $nodes = $visitor->beforeTraverse($nodes) ?? $nodes;
        }

        return $nodes;
    }

    public function enterNode(Node $node): ?Node
    {
        $replacement = null;

        foreach ($this->enterNodeVisitors as $visitor) {
            $result = $visitor->enterNode($node);

            if (null !== $result) {
                // Only a node is supported: the other values PHP-Parser allows,
                // e.g. NodeVisitor::REMOVE_NODE, are not handled.
                $node = $replacement = $result;
            }
        }

        return $replacement;
    }

    public function leaveNode(Node $node): ?Node
    {
        $replacement = null;

        foreach ($this->reversedLeaveNodeVisitors as $visitor) {
            $result = $visitor->leaveNode($node);

            if (null !== $result) {
                // Only a node is supported: the other values PHP-Parser allows,
                // e.g. NodeVisitor::REMOVE_NODE, are not handled.
                $node = $replacement = $result;
            }
        }

        return $replacement;
    }

    public function afterTraverse(array $nodes): array
    {
        foreach ($this->reversedAfterTraverseVisitors as $visitor) {
            $nodes = $visitor->afterTraverse($nodes) ?? $nodes;
        }

        return $nodes;
    }

    private static function assertImplementsAVisitorInterface(object $visitor): void
    {
        if (
            $visitor instanceof BeforeTraverseVisitor
            || $visitor instanceof EnterNodeVisitor
            || $visitor instanceof LeaveNodeVisitor
            || $visitor instanceof AfterTraverseVisitor
        ) {
            return;
        }

        throw new InvalidArgumentException(
            sprintf(
                'The visitor "%s" must implement at least one of "%s", "%s", "%s" or "%s".',
                $visitor::class,
                BeforeTraverseVisitor::class,
                EnterNodeVisitor::class,
                LeaveNodeVisitor::class,
                AfterTraverseVisitor::class,
            ),
        );
    }
}
