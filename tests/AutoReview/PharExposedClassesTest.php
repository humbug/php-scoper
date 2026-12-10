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

namespace Humbug\PhpScoper\AutoReview;

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use function array_keys;
use function array_shift;
use function class_exists;
use function interface_exists;
use function str_contains;
use function str_starts_with;

/**
 * The PHAR scopes PHP-Scoper itself. A patcher can only name a PHP-Scoper
 * class, e.g. in a type declaration, if the PHAR exposes it.
 *
 * @internal
 */
#[CoversNothing]
final class PharExposedClassesTest extends TestCase
{
    public function test_the_phar_exposes_the_classes_a_patcher_can_use(): void
    {
        $exposedClasses = (require __DIR__.'/../../scoper.inc.php')['expose-classes'];

        self::assertEqualsCanonicalizing(
            self::collectClassesReachableFromThePatchers(),
            $exposedClasses,
        );
    }

    /**
     * @return list<class-string>
     */
    private static function collectClassesReachableFromThePatchers(): array
    {
        $classesToVisit = [Patcher::class, ScopingContext::class];
        $visitedClasses = [];

        while ([] !== $classesToVisit) {
            $className = array_shift($classesToVisit);

            if (isset($visitedClasses[$className])) {
                continue;
            }

            $visitedClasses[$className] = true;

            foreach (self::getPublicApiMethods($className) as $method) {
                foreach (self::getMethodTypes($method) as $type) {
                    foreach (self::getPhpScoperClassNames($type) as $typeClassName) {
                        $classesToVisit[] = $typeClassName;
                    }
                }
            }
        }

        return array_keys($visitedClasses);
    }

    /**
     * @param class-string $className
     *
     * @return iterable<ReflectionMethod>
     */
    private static function getPublicApiMethods(string $className): iterable
    {
        foreach ((new ReflectionClass($className))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $docComment = $method->getDocComment();

            if (false === $docComment || !str_contains($docComment, '@internal')) {
                yield $method;
            }
        }
    }

    /**
     * @return iterable<ReflectionType>
     */
    private static function getMethodTypes(ReflectionMethod $method): iterable
    {
        $returnType = $method->getReturnType();

        if (null !== $returnType) {
            yield $returnType;
        }

        foreach ($method->getParameters() as $parameter) {
            $parameterType = $parameter->getType();

            if (null !== $parameterType) {
                yield $parameterType;
            }
        }
    }

    /**
     * @return iterable<class-string>
     */
    private static function getPhpScoperClassNames(ReflectionType $type): iterable
    {
        if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
            foreach ($type->getTypes() as $innerType) {
                yield from self::getPhpScoperClassNames($innerType);
            }

            return;
        }

        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return;
        }

        $typeName = $type->getName();

        if (
            str_starts_with($typeName, 'Humbug\PhpScoper\\')
            && (class_exists($typeName) || interface_exists($typeName))
        ) {
            yield $typeName;
        }
    }
}
