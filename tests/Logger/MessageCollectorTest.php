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

namespace Humbug\PhpScoper\Logger;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Stringable;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @internal
 */
#[CoversClass(MessageCollector::class)]
final class MessageCollectorTest extends TestCase
{
    /**
     * @param OutputInterface::VERBOSITY_* $verbosity
     * @param list<array{string, string}>  $expected
     */
    #[DataProvider('verbosityProvider')]
    public function test_it_keeps_the_messages_the_verbosity_shows_in_the_order_they_were_logged(
        int $verbosity,
        array $expected,
    ): void {
        $collector = new MessageCollector($verbosity);

        $collector->debug('debug message');
        $collector->warning('warning message');
        $collector->emergency('emergency message');
        $collector->info('info message');
        $collector->error('error message');
        $collector->notice('notice message');
        $collector->alert('alert message');
        $collector->critical('critical message');

        self::assertSame($expected, $collector->getMessages());
    }

    public static function verbosityProvider(): iterable
    {
        yield 'quiet' => [
            OutputInterface::VERBOSITY_QUIET,
            [],
        ];

        yield 'normal' => [
            OutputInterface::VERBOSITY_NORMAL,
            [
                [LogLevel::WARNING, 'warning message'],
                [LogLevel::EMERGENCY, 'emergency message'],
                [LogLevel::ERROR, 'error message'],
                [LogLevel::ALERT, 'alert message'],
                [LogLevel::CRITICAL, 'critical message'],
            ],
        ];

        yield 'verbose' => [
            OutputInterface::VERBOSITY_VERBOSE,
            [
                [LogLevel::WARNING, 'warning message'],
                [LogLevel::EMERGENCY, 'emergency message'],
                [LogLevel::ERROR, 'error message'],
                [LogLevel::NOTICE, 'notice message'],
                [LogLevel::ALERT, 'alert message'],
                [LogLevel::CRITICAL, 'critical message'],
            ],
        ];

        yield 'very verbose' => [
            OutputInterface::VERBOSITY_VERY_VERBOSE,
            [
                [LogLevel::WARNING, 'warning message'],
                [LogLevel::EMERGENCY, 'emergency message'],
                [LogLevel::INFO, 'info message'],
                [LogLevel::ERROR, 'error message'],
                [LogLevel::NOTICE, 'notice message'],
                [LogLevel::ALERT, 'alert message'],
                [LogLevel::CRITICAL, 'critical message'],
            ],
        ];

        yield 'debug' => [
            OutputInterface::VERBOSITY_DEBUG,
            [
                [LogLevel::DEBUG, 'debug message'],
                [LogLevel::WARNING, 'warning message'],
                [LogLevel::EMERGENCY, 'emergency message'],
                [LogLevel::INFO, 'info message'],
                [LogLevel::ERROR, 'error message'],
                [LogLevel::NOTICE, 'notice message'],
                [LogLevel::ALERT, 'alert message'],
                [LogLevel::CRITICAL, 'critical message'],
            ],
        ];
    }

    public function test_it_keeps_a_stringable_message_as_a_string(): void
    {
        $collector = new MessageCollector(OutputInterface::VERBOSITY_NORMAL);

        $collector->warning(
            new class implements Stringable {
                public function __toString(): string
                {
                    return 'stringable message';
                }
            },
        );

        self::assertSame(
            [[LogLevel::WARNING, 'stringable message']],
            $collector->getMessages(),
        );
    }

    #[DataProvider('invalidLevelProvider')]
    public function test_it_rejects_an_unknown_level(
        mixed $level,
        string $expectedMessage,
    ): void {
        $collector = new MessageCollector(OutputInterface::VERBOSITY_DEBUG);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($expectedMessage);

        $collector->log($level, 'message');
    }

    public static function invalidLevelProvider(): iterable
    {
        yield 'unknown level name' => [
            'fatal',
            'The log level "fatal" does not exist.',
        ];

        yield 'not a string' => [
            3,
            'The log level "int" does not exist.',
        ];
    }
}
