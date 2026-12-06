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

use Humbug\PhpScoper\PhpParser\NodeVisitor\Resolver\IdentifierResolver;
use Humbug\PhpScoper\Symbol\EnrichedReflector;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Const_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeVisitorAbstract;
use function count;

/**
 * Splits grouped constant declarations and replaces exposed constants by `define`.
 *
 * ```
 * const DUMMY_CONST = 'foo';
 * ```
 *
 * =>
 *
 * ```
 * define('DUMMY_CONST', 'foo');
 * ```
 *
 * A grouped declaration is returned as separate statements from `leaveNode()`
 * so the remaining `const` statements stay at their original nesting level.
 *
 * @private
 */
final class ConstStmtReplacer extends NodeVisitorAbstract
{
    public function __construct(
        private readonly IdentifierResolver $identifierResolver,
        private readonly EnrichedReflector $enrichedReflector,
    ) {
    }

    public function leaveNode(Node $node)
    {
        if (!$node instanceof Const_) {
            return null;
        }

        $isGrouped = count($node->consts) > 1;
        $statements = [];

        foreach ($node->consts as $constant) {
            $statement = $node;

            if ($isGrouped) {
                $statement = clone $node;
                $statement->consts = [$constant];
            }

            $statements[] = $this->replaceConst($statement, $constant) ?? $statement;
        }

        return $isGrouped ? $statements : $statements[0];
    }

    private function replaceConst(Const_ $const, Node\Const_ $constant): ?Node
    {
        $resolvedConstantName = $this->identifierResolver->resolveIdentifier(
            $constant->name,
        );

        if (!$this->enrichedReflector->isExposedConstant((string) $resolvedConstantName)) {
            // No replacement
            return null;
        }

        return self::createConstDefineNode(
            (string) $resolvedConstantName,
            $constant->value,
        );
    }

    private static function createConstDefineNode(string $name, Expr $value): Node
    {
        return new Expression(
            new FuncCall(
                new FullyQualified('define'),
                [
                    new Arg(
                        new String_($name),
                    ),
                    new Arg($value),
                ],
            ),
        );
    }
}
