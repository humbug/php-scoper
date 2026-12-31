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

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use function Safe\preg_replace_callback;
use function sprintf;

/**
 * Prefixes the class of the `Class@method` handler written in the payload of
 * the queued jobs.
 *
 * @internal
 */
final readonly class LaravelQueuedJobHandlerPatcher implements Patcher
{
    private const HANDLER_REGEX = '/(?<quote>[\'"])(?<class>\\\{0,2}'.NameInString::LEADING_NAMESPACES_REGEX.'Illuminate\\\{1,2}Queue\\\{1,2}CallQueuedHandler)(?<method>@\w+)\k<quote>/';

    private LaravelFile $queue;

    public function __construct()
    {
        $this->queue = new LaravelFile('queue', 'Queue', 'Queue.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->queue->matches($filePath)) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            self::HANDLER_REGEX,
            static fn (array $matches): string => $matches['quote']
                .NameInString::prefixClass($matches['class'], $prefix, $symbolReflector)
                .$matches['method']
                .$matches['quote'],
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the handler of the queued jobs in "%s". The Laravel queued jobs may fail with "Target class [Illuminate\Queue\CallQueuedHandler] does not exist".',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
