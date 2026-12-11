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
use function array_column;

/**
 * @internal
 */
#[CoversClass(LaravelOncePatcher::class)]
#[CoversClass(LaravelFile::class)]
final class LaravelOncePatcherTest extends TestCase
{
    /**
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_makes_once_ignore_the_frame_of_the_function_alias(
        string $filePath,
        string $contents,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create([], [], $logger);

        $actual = (new LaravelOncePatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13, scoped' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(
                        \debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 2),
                        $callback,
                    );

                    return $onceable ? Once::instance()->value($onceable) : \call_user_func($callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(
                        (static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)),
                        $callback,
                    );

                    return $onceable ? Once::instance()->value($onceable) : \call_user_func($callback);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Laravel 12 and 13, not scoped, in the split package' => [
            'filePath' => 'vendor/illuminate/support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(
                        debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2),
                        $callback,
                    );
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(
                        (static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)),
                        $callback,
                    );
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'trace read on the line of the call' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(debug_backtrace( DEBUG_BACKTRACE_PROVIDE_OBJECT , 2 ), $callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace((static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)), $callback);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2), $callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2), $callback);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'helpers of another component' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2), $callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2), $callback);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already patched' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace((static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)), $callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromTrace((static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)), $callback);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Laravel 10: no once()' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function optional($value = null, ?callable $callback = null)
                {
                    return new Optional($value);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function optional($value = null, ?callable $callback = null)
                {
                    return new Optional($value);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'once() reading its caller another way' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Support/helpers.php',
            'contents' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromCaller($callback);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function once(callable $callback)
                {
                    $onceable = Onceable::tryFromCaller($callback);
                }

                PHP,
            'expectedWarnings' => [
                'Could not find how once() reads its caller in "vendor/laravel/framework/src/Illuminate/Support/helpers.php". The Laravel helper once() may return the value memoized for another caller.',
            ],
        ];
    }
}
