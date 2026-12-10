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

namespace Humbug\PhpScoper\PhpParser;

use Humbug\PhpScoper\PhpParser\NodeVisitor\ExcludedFunctionExistsEnricher;
use Humbug\PhpScoper\PhpParser\NodeVisitor\ExcludedFunctionExistsStringNodeStack;
use Humbug\PhpScoper\PhpParser\NodeVisitor\NamespaceStmt\NamespaceStmtCollection;
use Humbug\PhpScoper\PhpParser\NodeVisitor\Resolver\IdentifierResolver;
use Humbug\PhpScoper\PhpParser\NodeVisitor\UseStmt\UseStmtCollection;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PhpParser\NodeTraverser as PhpParserNodeTraverser;
use PhpParser\NodeTraverserInterface;
use PhpParser\NodeVisitor as PhpParserNodeVisitor;
use PhpParser\NodeVisitor\NameResolver;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * @private
 */
class TraverserFactory
{
    public function __construct(
        private readonly SymbolReflector $reflector,
        private readonly string $prefix,
        private readonly SymbolRecorder $symbolRecorder,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly bool $cloneStatements = false,
    ) {
    }

    public function create(PhpScoper $scoper, string $filePath): NodeTraverserInterface
    {
        return self::createTraverser(
            $this->cloneStatements,
            self::createNodeVisitors(
                $this->prefix,
                $this->reflector,
                $scoper,
                $this->symbolRecorder,
                $this->logger,
                $filePath,
            ),
        );
    }

    /**
     * @param PhpParserNodeVisitor[] $nodeVisitors
     */
    private static function createTraverser(
        bool $cloneStatements,
        array $nodeVisitors,
    ): NodeTraverserInterface {
        $traverser = new NodeTraverser(
            new PhpParserNodeTraverser(),
        );

        if ($cloneStatements) {
            $traverser = new CloningNodeTraverser($traverser);
        }

        foreach ($nodeVisitors as $nodeVisitor) {
            $traverser->addVisitor($nodeVisitor);
        }

        return $traverser;
    }

    /**
     * @return PhpParserNodeVisitor[]
     */
    private static function createNodeVisitors(
        string $prefix,
        SymbolReflector $reflector,
        PhpScoper $scoper,
        SymbolRecorder $symbolRecorder,
        LoggerInterface $logger,
        string $filePath,
    ): array {
        $namespaceStatements = new NamespaceStmtCollection();
        $useStatements = new UseStmtCollection();

        $nameResolver = new NameResolver(
            options: ['preserveOriginalNames' => true],
        );
        $identifierResolver = new IdentifierResolver($nameResolver);
        $stringNodePrefixer = new StringNodePrefixer(
            $scoper,
            $logger,
            $filePath,
        );

        $excludedFunctionExistsStringNodeStack = new ExcludedFunctionExistsStringNodeStack();

        return [
            $nameResolver,
            new NodeVisitor\AttributeAppender\ParentNodeAppender(),
            new NodeVisitor\AttributeAppender\IdentifierNameAppender($identifierResolver),

            new NodeVisitor\NamespaceStmt\NamespaceStmtPrefixer(
                $prefix,
                $reflector,
                $namespaceStatements,
            ),

            new NodeVisitor\UseStmt\UseStmtCollector(
                $namespaceStatements,
                $useStatements,
            ),
            new NodeVisitor\UseStmt\UseStmtPrefixer(
                $prefix,
                $reflector,
            ),

            new NodeVisitor\FunctionIdentifierRecorder(
                $prefix,
                $identifierResolver,
                $symbolRecorder,
                $reflector,
                new FunctionAliasSignatureFactory(
                    $reflector,
                    $logger,
                    $filePath,
                ),
            ),
            new NodeVisitor\ClassIdentifierRecorder(
                $prefix,
                $identifierResolver,
                $symbolRecorder,
                $reflector,
            ),
            new NodeVisitor\NameStmtPrefixer(
                $prefix,
                $namespaceStatements,
                $useStatements,
                $reflector,
            ),
            new NodeVisitor\StringScalarPrefixer(
                $prefix,
                $reflector,
                $excludedFunctionExistsStringNodeStack,
            ),
            new NodeVisitor\NewdocPrefixer($stringNodePrefixer),
            new NodeVisitor\EvalPrefixer($stringNodePrefixer),

            new NodeVisitor\ClassAliasStmtAppender(
                $identifierResolver,
                $symbolRecorder,
            ),
            new ExcludedFunctionExistsEnricher(
                $prefix,
                $excludedFunctionExistsStringNodeStack,
            ),
            new NodeVisitor\MultiConstStmtReplacer(),
            new NodeVisitor\ConstStmtReplacer(
                $identifierResolver,
                $reflector,
                $logger,
                $filePath,
            ),
            new NodeVisitor\MismatchingOriginalNodeRemover(),
        ];
    }
}
