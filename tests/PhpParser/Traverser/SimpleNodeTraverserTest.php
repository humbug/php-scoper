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
use Humbug\PhpScoper\PhpParser\Framework\AfterTraverseVisitor;
use Humbug\PhpScoper\PhpParser\Framework\BeforeTraverseVisitor;
use Humbug\PhpScoper\PhpParser\Framework\EnterNodeVisitor;
use Humbug\PhpScoper\PhpParser\Framework\LeaveNodeVisitor;
use InvalidArgumentException;
use LogicException;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\NodeVisitor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function sprintf;

/**
 * @internal
 */
#[CoversClass(SimpleNodeTraverser::class)]
final class SimpleNodeTraverserTest extends TestCase
{
    /**
     * @param Node[]        $statements
     * @param NodeVisitor[] $visitors
     * @param Node[]        $expectedStatements
     * @param list<string>  $expectedCalls
     */
    #[DataProvider('traversalProvider')]
    public function test_it_traverses_the_nodes_with_the_visitors(
        array $statements,
        array $visitors,
        CallLog $log,
        array $expectedStatements,
        array $expectedCalls,
    ): void {
        $traversedStatements = SimpleNodeTraverser::create($visitors)->traverse($statements);

        self::assertEquals($expectedStatements, $traversedStatements);
        self::assertSame($expectedCalls, $log->getCalls());
    }

    public static function traversalProvider(): iterable
    {
        $log = new CallLog();

        yield 'calls the hooks in the same order as the PHP-Parser traverser' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                self::createRecordingVisitor('first', $log),
                self::createRecordingVisitor('second', $log),
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('a'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'second::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'second::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:a)',
                'second::enterNode(Expr_Variable:a)',
                'second::leaveNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:a)',
                'second::leaveNode(Stmt_Expression)',
                'first::leaveNode(Stmt_Expression)',
                'second::afterTraverse',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'traverses all the statements' => [
            'statements' => [
                new Expression(new Variable('a')),
                new Expression(new Variable('b')),
            ],
            'visitors' => [
                self::createRecordingVisitor('first', $log),
            ],
            'log' => $log,
            'expectedStatements' => [
                new Expression(new Variable('a')),
                new Expression(new Variable('b')),
            ],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:a)',
                'first::leaveNode(Stmt_Expression)',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:b)',
                'first::leaveNode(Expr_Variable:b)',
                'first::leaveNode(Stmt_Expression)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'calls only the hooks of the interfaces a visitor implements' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                new class('beforeOnly', $log) extends RecordingVisitor implements BeforeTraverseVisitor {},
                new class('enterOnly', $log) extends RecordingVisitor implements EnterNodeVisitor {},
                new class('leaveOnly', $log) extends RecordingVisitor implements LeaveNodeVisitor {},
                new class('afterOnly', $log) extends RecordingVisitor implements AfterTraverseVisitor {},
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('a'))],
            'expectedCalls' => [
                'beforeOnly::beforeTraverse',
                'enterOnly::enterNode(Stmt_Expression)',
                'enterOnly::enterNode(Expr_Variable:a)',
                'leaveOnly::leaveNode(Expr_Variable:a)',
                'leaveOnly::leaveNode(Stmt_Expression)',
                'afterOnly::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'the next visitors receive the replaced node' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                self::createRecordingVisitor(
                    'first',
                    $log,
                    leaveNode: self::renameVariable('c', 'd'),
                ),
                self::createRecordingVisitor(
                    'second',
                    $log,
                    enterNode: self::renameVariable('a', 'b'),
                ),
                self::createRecordingVisitor(
                    'third',
                    $log,
                    leaveNode: self::renameVariable('b', 'c'),
                ),
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('d'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'second::beforeTraverse',
                'third::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'second::enterNode(Stmt_Expression)',
                'third::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:a)',
                'second::enterNode(Expr_Variable:a)',
                'third::enterNode(Expr_Variable:b)',
                'third::leaveNode(Expr_Variable:b)',
                'second::leaveNode(Expr_Variable:c)',
                'first::leaveNode(Expr_Variable:c)',
                'third::leaveNode(Stmt_Expression)',
                'second::leaveNode(Stmt_Expression)',
                'first::leaveNode(Stmt_Expression)',
                'third::afterTraverse',
                'second::afterTraverse',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'calls each visitor only for the nodes of its types' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                new class('node', $log) extends RecordingVisitor implements EnterNodeVisitor {},
                new class('expr', $log) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [Expr::class];
                    }
                },
                new class('variable', $log) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [Variable::class];
                    }
                },
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('a'))],
            'expectedCalls' => [
                'node::enterNode(Stmt_Expression)',
                'node::enterNode(Expr_Variable:a)',
                'expr::enterNode(Expr_Variable:a)',
                'variable::enterNode(Expr_Variable:a)',
            ],
        ];

        $log = new CallLog();

        yield 'only the next visitors of its type receive a replaced node of another type' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                new class('stringBefore', $log) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [String_::class];
                    }
                },
                new class('replacer', $log, static fn (Node $node): ?Node => $node instanceof Variable ? new String_('a') : null) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [Variable::class];
                    }
                },
                new class('variableAfter', $log) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [Variable::class];
                    }
                },
                new class('stringAfter', $log) extends RecordingVisitor implements EnterNodeVisitor {
                    public static function getEnterNodeTypes(): array
                    {
                        return [String_::class];
                    }
                },
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new String_('a'))],
            'expectedCalls' => [
                'replacer::enterNode(Expr_Variable:a)',
                'stringAfter::enterNode(Scalar_String)',
            ],
        ];

        $log = new CallLog();

        yield 'keeps the replacement of an entered node' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                self::createRecordingVisitor(
                    'first',
                    $log,
                    enterNode: self::renameVariable('a', 'b'),
                ),
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('b'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:b)',
                'first::leaveNode(Stmt_Expression)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'keeps the replacement of an entered node of an array' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                self::createRecordingVisitor(
                    'first',
                    $log,
                    enterNode: self::replaceStatement('a', 'b'),
                ),
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('b'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:b)',
                'first::leaveNode(Expr_Variable:b)',
                'first::leaveNode(Stmt_Expression)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'keeps the replacement of a left node of an array' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                self::createRecordingVisitor(
                    'first',
                    $log,
                    leaveNode: self::replaceStatement('a', 'b'),
                ),
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('b'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:a)',
                'first::leaveNode(Stmt_Expression)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'keeps the nodes returned by the traverse hooks' => [
            'statements' => [new Expression(new Variable('a'))],
            'visitors' => [
                new class('first', $log) extends RecordingVisitor implements BeforeTraverseVisitor, EnterNodeVisitor, AfterTraverseVisitor {
                    public function beforeTraverse(array $nodes): array
                    {
                        parent::beforeTraverse($nodes);

                        return [new Expression(new Variable('b'))];
                    }

                    public function afterTraverse(array $nodes): array
                    {
                        parent::afterTraverse($nodes);

                        return [new Expression(new Variable('c'))];
                    }
                },
            ],
            'log' => $log,
            'expectedStatements' => [new Expression(new Variable('c'))],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_Variable:b)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'traverses the sub-nodes following an array' => [
            'statements' => [
                new If_(
                    new Variable('a'),
                    ['else' => new Else_()],
                ),
            ],
            'visitors' => [
                self::createRecordingVisitor('first', $log),
            ],
            'log' => $log,
            'expectedStatements' => [
                new If_(
                    new Variable('a'),
                    ['else' => new Else_()],
                ),
            ],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_If)',
                'first::enterNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:a)',
                'first::enterNode(Stmt_Else)',
                'first::leaveNode(Stmt_Else)',
                'first::leaveNode(Stmt_If)',
                'first::afterTraverse',
            ],
        ];

        $log = new CallLog();

        yield 'skips the array items that are not nodes' => [
            'statements' => [
                new Expression(
                    new List_([
                        null,
                        new ArrayItem(new Variable('a')),
                    ]),
                ),
            ],
            'visitors' => [
                self::createRecordingVisitor('first', $log),
            ],
            'log' => $log,
            'expectedStatements' => [
                new Expression(
                    new List_([
                        null,
                        new ArrayItem(new Variable('a')),
                    ]),
                ),
            ],
            'expectedCalls' => [
                'first::beforeTraverse',
                'first::enterNode(Stmt_Expression)',
                'first::enterNode(Expr_List)',
                'first::enterNode(ArrayItem)',
                'first::enterNode(Expr_Variable:a)',
                'first::leaveNode(Expr_Variable:a)',
                'first::leaveNode(ArrayItem)',
                'first::leaveNode(Expr_List)',
                'first::leaveNode(Stmt_Expression)',
                'first::afterTraverse',
            ],
        ];
    }

    public function test_visitors_cannot_be_added(): void
    {
        $traverser = SimpleNodeTraverser::create([]);

        $this->expectException(LogicException::class);

        $traverser->addVisitor(self::createRecordingVisitor('first', new CallLog()));
    }

    public function test_visitors_cannot_be_removed(): void
    {
        $visitor = self::createRecordingVisitor('first', new CallLog());
        $traverser = SimpleNodeTraverser::create([$visitor]);

        $this->expectException(LogicException::class);

        $traverser->removeVisitor($visitor);
    }

    public function test_it_rejects_a_visitor_implementing_none_of_the_visitor_interfaces(): void
    {
        $visitor = new class('none', new CallLog()) extends RecordingVisitor {};

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            sprintf(
                'The visitor "%s" must implement at least one of "%s", "%s", "%s" or "%s".',
                $visitor::class,
                BeforeTraverseVisitor::class,
                EnterNodeVisitor::class,
                LeaveNodeVisitor::class,
                AfterTraverseVisitor::class,
            ),
        );

        SimpleNodeTraverser::create([$visitor]);
    }

    /**
     * @param null|Closure(Node): ?Node $enterNode
     * @param null|Closure(Node): ?Node $leaveNode
     */
    private static function createRecordingVisitor(
        string $name,
        CallLog $log,
        ?Closure $enterNode = null,
        ?Closure $leaveNode = null,
    ): RecordingVisitor {
        return new class($name, $log, $enterNode, $leaveNode) extends RecordingVisitor implements BeforeTraverseVisitor, EnterNodeVisitor, LeaveNodeVisitor, AfterTraverseVisitor {};
    }

    /**
     * @return Closure(Node): ?Node
     */
    private static function replaceStatement(string $from, string $to): Closure
    {
        return static fn (Node $node): ?Node => $node instanceof Expression
            && $node->expr instanceof Variable
            && $from === $node->expr->name
                ? new Expression(new Variable($to))
                : null;
    }

    /**
     * @return Closure(Node): ?Node
     */
    private static function renameVariable(string $from, string $to): Closure
    {
        return static fn (Node $node): ?Node => $node instanceof Variable && $from === $node->name
            ? new Variable($to)
            : null;
    }
}
