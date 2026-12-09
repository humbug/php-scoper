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

use LogicException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionAttribute;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use function array_map;
use function in_array;
use function preg_match;
use function sprintf;

/**
 * @internal
 */
#[CoversNothing]
#[Group('integration')]
final class TestGroupsTest extends TestCase
{
    private const NO_COVERAGE_GROUP = 'integration';

    /**
     * @param class-string<TestCase> $testClassName
     */
    #[DataProvider('phpUnitTestCaseProvider')]
    public function test_a_test_is_in_the_integration_group_if_and_only_if_it_covers_nothing(string $testClassName): void
    {
        $testClass = new ReflectionClass($testClassName);

        $coversNothing = [] !== $testClass->getAttributes(CoversNothing::class);
        $isInNoCoverageGroup = in_array(
            self::NO_COVERAGE_GROUP,
            self::getGroups($testClass),
            true,
        );

        self::assertSame(
            $coversNothing,
            $isInNoCoverageGroup,
            $coversNothing
                ? 'A test that covers nothing must be in the "integration" group as Infection skips it.'
                : 'A test in the "integration" group must cover nothing as Infection skips it.',
        );
    }

    /**
     * @return iterable<class-string<TestCase>, array{class-string<TestCase>}>
     */
    public static function phpUnitTestCaseProvider(): iterable
    {
        $files = Finder::create()
            ->files()
            ->in(__DIR__.'/..')
            ->name('*Test.php')
            ->notPath('Fixtures');

        foreach ($files as $file) {
            $contents = $file->getContents();

            if (1 !== preg_match('/^namespace (?<namespace>[^;]+);/m', $contents, $namespaceMatches)
                || 1 !== preg_match('/^(?:final |abstract )?class (?<class>\w+)/m', $contents, $classMatches)
            ) {
                throw new LogicException(
                    sprintf(
                        'Could not find the namespace or the class name of the test "%s".',
                        $file->getPathname(),
                    ),
                );
            }

            /** @var class-string<TestCase> $className */
            $className = $namespaceMatches['namespace'].'\\'.$classMatches['class'];

            yield $className => [$className];
        }
    }

    /**
     * @param ReflectionClass<TestCase> $testClass
     *
     * @return list<string>
     */
    private static function getGroups(ReflectionClass $testClass): array
    {
        return array_map(
            static fn (ReflectionAttribute $attribute) => $attribute->newInstance()->name(),
            $testClass->getAttributes(Group::class),
        );
    }
}
