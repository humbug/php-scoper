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
#[CoversClass(LaravelQueuedJobHandlerPatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(NameInString::class)]
final class LaravelQueuedJobHandlerPatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_class_of_the_queued_job_handler(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelQueuedJobHandlerPatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = $this->withCreatePayloadHooks($queue, [
                    'displayName' => $this->getDisplayName($job),
                    'job' => 'Illuminate\Queue\CallQueuedHandler@call',
                ]);

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = $this->withCreatePayloadHooks($queue, [
                    'displayName' => $this->getDisplayName($job),
                    'job' => 'Humbug\\Illuminate\\Queue\\CallQueuedHandler@call',
                ]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'split package' => [
            'filePath' => 'vendor/illuminate/queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => 'Humbug\\Illuminate\\Queue\\CallQueuedHandler@call'];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'escaped separators in a double-quoted string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => "\\Illuminate\\Queue\\CallQueuedHandler@call"];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => "\\Humbug\\Illuminate\\Queue\\CallQueuedHandler@call"];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded class' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => ['Illuminate\Queue\CallQueuedHandler'],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'class of an excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'excludedNamespaces' => ['Illuminate\Queue'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => 'Illuminate\Queue\CallQueuedHandler@call'];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already prefixed' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => 'Humbug\\Illuminate\\Queue\\CallQueuedHandler@call'];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => 'Humbug\\Illuminate\\Queue\\CallQueuedHandler@call'];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'handler not found' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Queue/Queue.php',
            'contents' => <<<'PHP'
                <?php

                $payload = ['job' => [CallQueuedHandler::class, 'call']];

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $payload = ['job' => [CallQueuedHandler::class, 'call']];

                PHP,
            'expectedWarnings' => [
                'Could not find the handler of the queued jobs in "vendor/laravel/framework/src/Illuminate/Queue/Queue.php". The Laravel queued jobs may fail with "Target class [Illuminate\Queue\CallQueuedHandler] does not exist".',
            ],
        ];
    }
}
