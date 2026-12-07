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

namespace Humbug\PhpScoper\PhpParser\Printer;

use PhpParser\Node;
use PhpParser\Node\Stmt\InlineHTML;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\PrettyPrinter;
use PhpParser\Token;
use function Safe\preg_replace;
use function str_ends_with;
use const T_CLOSE_TAG;
use const T_INLINE_HTML;
use const T_OPEN_TAG_WITH_ECHO;

final readonly class StandardPrinter implements Printer
{
    public function __construct(private PrettyPrinter $decoratedPrinter)
    {
    }

    public function print(array $newStmts, array $oldStmts, array $oldTokens): string
    {
        if (self::containsInlineHtml($oldTokens)) {
            return $this->decoratedPrinter->prettyPrintFile($newStmts)."\n";
        }

        $printedStatements = $this->decoratedPrinter->printFormatPreserving(
            self::removeMismatchingOriginalNodes($newStmts),
            $oldStmts,
            $oldTokens,
        );

        $printedStatements = self::removeOpeningTagBeforeLeadingInlineHtml(
            $newStmts,
            $printedStatements,
        );

        return str_ends_with($printedStatements, "\n")
            ? $printedStatements
            : $printedStatements."\n";
    }

    /**
     * @param Node[] $statements
     */
    private static function removeOpeningTagBeforeLeadingInlineHtml(
        array $statements,
        string $printedStatements,
    ): string {
        return ($statements[0] ?? null) instanceof InlineHTML
            ? preg_replace('/^<\?php\s+\?>\r?\n?/', '', $printedStatements)
            : $printedStatements;
    }

    /**
     * @param Token[] $tokens
     */
    private static function containsInlineHtml(array $tokens): bool
    {
        foreach ($tokens as $index => $token) {
            if (
                $token->is([T_OPEN_TAG_WITH_ECHO, T_CLOSE_TAG])
                || ($index > 0 && $token->is(T_INLINE_HTML))
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param Node[] $statements
     *
     * @return Node[]
     */
    private static function removeMismatchingOriginalNodes(array $statements): array
    {
        $traverser = new NodeTraverser(
            new class extends NodeVisitorAbstract {
                public function enterNode(Node $node): null
                {
                    $originalNode = $node->getAttribute('origNode');

                    if ($originalNode instanceof Node && $originalNode::class !== $node::class) {
                        $node->setAttribute('origNode', null);
                    }

                    return null;
                }
            },
        );

        return $traverser->traverse($statements);
    }
}
