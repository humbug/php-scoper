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

use Humbug\PhpScoper\Symbol\EnrichedReflector;
use Humbug\PhpScoper\Symbol\FunctionAliasParameter;
use Humbug\PhpScoper\Symbol\FunctionAliasSignature;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\UnaryPlus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Function_;
use Psr\Log\LoggerInterface;
use function array_slice;
use function array_unshift;
use function array_values;
use function count;
use function implode;
use function in_array;
use function is_string;
use function sprintf;
use function strtolower;

/**
 * @private
 */
final readonly class FunctionAliasSignatureFactory
{
    public function __construct(
        private EnrichedReflector $reflector,
        private LoggerInterface $logger,
        private string $filePath,
    ) {
    }

    /**
     * Returns null when the alias does not need a signature, so that it
     * forwards every argument through its variadic parameter: when the
     * function has no by-reference parameter and does not return by
     * reference, or when a parameter cannot be copied.
     */
    public function create(Function_ $function, string $functionName): ?FunctionAliasSignature
    {
        $fallback = $function->byRef
            ? new FunctionAliasSignature(returnsByReference: true)
            : null;

        $copiedParams = self::getParamsUpToTheLastByReferenceOne($function);

        if ([] === $copiedParams) {
            return $fallback;
        }

        $parameters = [];
        $isFollowedByARequiredParameter = false;

        for ($index = count($copiedParams) - 1; $index >= 0; --$index) {
            $param = $copiedParams[$index];
            $name = $param->var instanceof Variable ? $param->var->name : null;

            if (!is_string($name)) {
                return $fallback;
            }

            $defaultValue = null;

            // PHP treats an optional parameter followed by a required one as
            // required, so its default value is never used.
            if (null !== $param->default && !$isFollowedByARequiredParameter) {
                $defaultValue = $this->printDefaultValue($param->default);

                if (null === $defaultValue) {
                    $this->warnOfUncopiableDefaultValue($functionName, $name, $param);

                    return $fallback;
                }
            }

            if (null === $param->default && !$param->variadic) {
                $isFollowedByARequiredParameter = true;
            }

            array_unshift(
                $parameters,
                new FunctionAliasParameter(
                    $name,
                    byReference: $param->byRef,
                    variadic: $param->variadic,
                    defaultValue: $defaultValue,
                ),
            );
        }

        return new FunctionAliasSignature(
            returnsByReference: $function->byRef,
            parameters: $parameters,
        );
    }

    private function warnOfUncopiableDefaultValue(string $functionName, string $parameterName, Param $param): void
    {
        $line = $param->getStartLine();

        $this->logger->warning(
            sprintf(
                'The alias of the function "%s" does not pass references on: the default value of the parameter $%s (%s:%d) cannot be copied to it.',
                $functionName,
                $parameterName,
                $this->filePath,
                $line,
            ),
            [
                'file' => $this->filePath,
                'line' => $line,
            ],
        );
    }

    /**
     * @return list<Param>
     */
    private static function getParamsUpToTheLastByReferenceOne(Function_ $function): array
    {
        $params = array_values($function->params);
        $lastByReferenceIndex = null;

        foreach ($params as $index => $param) {
            if ($param->byRef) {
                $lastByReferenceIndex = $index;
            }
        }

        return null === $lastByReferenceIndex
            ? []
            : array_slice($params, 0, $lastByReferenceIndex + 1);
    }

    /**
     * Prints only the default values that have the same meaning in the
     * function alias as in the function declaration: the alias may be in a
     * different namespace and has no use statements.
     */
    private function printDefaultValue(Expr $expr): ?string
    {
        if ($expr instanceof Int_ || $expr instanceof Float_) {
            return self::getRawValue($expr);
        }

        if ($expr instanceof String_) {
            return in_array($expr->getAttribute('kind'), [String_::KIND_SINGLE_QUOTED, String_::KIND_DOUBLE_QUOTED], true)
                ? self::getRawValue($expr)
                : null;
        }

        if ($expr instanceof UnaryMinus || $expr instanceof UnaryPlus) {
            $value = $this->printDefaultValue($expr->expr);

            return null === $value
                ? null
                : ($expr instanceof UnaryMinus ? '-' : '+').$value;
        }

        if ($expr instanceof Array_) {
            return $this->printArray($expr);
        }

        if ($expr instanceof ConstFetch) {
            return $this->printConstant($expr);
        }

        return null;
    }

    private function printArray(Array_ $array): ?string
    {
        $items = [];

        foreach ($array->items as $item) {
            if ($item->byRef || $item->unpack) {
                return null;
            }

            $value = $this->printDefaultValue($item->value);
            $key = null === $item->key ? null : $this->printDefaultValue($item->key);

            if (null === $value || (null !== $item->key && null === $key)) {
                return null;
            }

            $items[] = null === $key ? $value : $key.' => '.$value;
        }

        return '['.implode(', ', $items).']';
    }

    private static function getRawValue(Node $node): ?string
    {
        $rawValue = $node->getAttribute('rawValue');

        return is_string($rawValue) ? $rawValue : null;
    }

    private function printConstant(ConstFetch $constant): ?string
    {
        $name = $constant->name;
        $lowercaseName = strtolower($name->toString());

        if (in_array($lowercaseName, ['true', 'false', 'null'], true)) {
            return $lowercaseName;
        }

        // A relative name such as Foo\BAR depends on the namespace it is in.
        if (!($name instanceof FullyQualified) && !$name->isUnqualified()) {
            return null;
        }

        return $this->reflector->isConstantInternal($name->toString())
            ? '\\'.$name->toString()
            : null;
    }
}
