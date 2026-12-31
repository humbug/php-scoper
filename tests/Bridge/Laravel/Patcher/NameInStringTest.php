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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(NameInString::class)]
final class NameInStringTest extends TestCase
{
    #[DataProvider('nameProvider')]
    public function test_it_resolves_the_name_written_in_a_string(
        string $name,
        string $expected,
    ): void {
        $actual = NameInString::resolve($name);

        self::assertSame($expected, $actual);
    }

    public static function nameProvider(): iterable
    {
        yield 'separators not escaped' => [
            'name' => 'Illuminate\Queue\Queue',
            'expected' => 'Illuminate\Queue\Queue',
        ];

        yield 'escaped separators' => [
            'name' => 'Illuminate\\\Queue\\\Queue',
            'expected' => 'Illuminate\Queue\Queue',
        ];

        yield 'leading and trailing separators' => [
            'name' => '\Illuminate\Queue\\\\',
            'expected' => 'Illuminate\Queue',
        ];
    }

    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     */
    #[DataProvider('classProvider')]
    public function test_it_prefixes_a_class_name_unless_it_is_prefixed_or_excluded(
        string $class,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
    ): void {
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, new RecordingLogger());

        $actual = NameInString::prefixClass($class, 'Humbug\Scoped', $context->getSymbolReflector());

        self::assertSame($expected, $actual);
    }

    public static function classProvider(): iterable
    {
        yield 'separators not escaped' => [
            'class' => 'Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'escaped separators' => [
            'class' => 'Illuminate\\\Queue\\\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'leading separator' => [
            'class' => '\Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => '\\\Humbug\\\Scoped\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'already prefixed' => [
            'class' => 'Humbug\Scoped\Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\Scoped\Illuminate\Queue\CallQueuedHandler',
        ];

        yield 'starts with the first part of the prefix only' => [
            'class' => 'Humbug\Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Humbug\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'excluded class' => [
            'class' => 'Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => ['Illuminate\Queue\CallQueuedHandler'],
            'expected' => 'Illuminate\Queue\CallQueuedHandler',
        ];

        yield 'other class excluded' => [
            'class' => 'Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => [],
            'excludedClasses' => ['Illuminate\Queue\Queue'],
            'expected' => 'Humbug\\\Scoped\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'class of an excluded namespace' => [
            'class' => 'Illuminate\\\Queue\\\CallQueuedHandler',
            'excludedNamespaces' => ['Illuminate'],
            'excludedClasses' => [],
            'expected' => 'Illuminate\\\Queue\\\CallQueuedHandler',
        ];

        yield 'excluded namespace named like the class' => [
            'class' => 'Illuminate\Queue\CallQueuedHandler',
            'excludedNamespaces' => ['Illuminate\Queue\CallQueuedHandler'],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Illuminate\\\Queue\\\CallQueuedHandler',
        ];
    }

    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     */
    #[DataProvider('namespaceProvider')]
    public function test_it_prefixes_a_namespace_unless_it_is_prefixed_or_excluded(
        string $namespace,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
    ): void {
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, new RecordingLogger());

        $actual = NameInString::prefixNamespace($namespace, 'Humbug\Scoped', $context->getSymbolReflector());

        self::assertSame($expected, $actual);
    }

    public static function namespaceProvider(): iterable
    {
        yield 'trailing separator' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
        ];

        yield 'leading separator, separators not escaped' => [
            'namespace' => '\Illuminate\Console\\\\',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => '\\\Humbug\\\Scoped\\\Illuminate\\\Console\\\\',
        ];

        yield 'no trailing separator' => [
            'namespace' => 'Database\Factories',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories',
        ];

        yield 'already prefixed' => [
            'namespace' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
        ];

        yield 'excluded namespace' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => ['Database\Factories'],
            'excludedClasses' => [],
            'expected' => 'Database\\\Factories\\\\',
        ];

        yield 'excluded parent namespace' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => ['Database'],
            'excludedClasses' => [],
            'expected' => 'Database\\\Factories\\\\',
        ];

        yield 'excluded sub-namespace' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => ['Database\Factories\Blog'],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
        ];

        yield 'namespace matching an excluded namespace regex' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => ['/^Database\\\Fact/'],
            'excludedClasses' => [],
            'expected' => 'Database\\\Factories\\\\',
        ];

        yield 'excluded namespace regex matching a sub-namespace only' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => ['/^Database\\\Factories\\\Blog$/'],
            'excludedClasses' => [],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
        ];

        yield 'excluded class named like the namespace' => [
            'namespace' => 'Database\\\Factories\\\\',
            'excludedNamespaces' => [],
            'excludedClasses' => ['Database\Factories'],
            'expected' => 'Humbug\\\Scoped\\\Database\\\Factories\\\\',
        ];
    }
}
