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
use function str_contains;

/**
 * Makes `once()` identify its caller when it is called through the function
 * alias declared in `scoper-autoload.php`: the alias adds a frame to the stack
 * trace, hence every call would otherwise share the same caller.
 *
 * @internal
 */
final readonly class LaravelOncePatcher implements Patcher
{
    private const CALLER_TRACE_REGEX = '/(?<=tryFromTrace\()(?<leadingSpace>\s*)\\\?debug_backtrace\(\s*\\\?DEBUG_BACKTRACE_PROVIDE_OBJECT\s*,\s*2\s*\)/';

    private const ALIAS_FRAME_MARKER = '$trace[1][\'function\']';

    private const CALLER_TRACE_WITHOUT_ALIAS = <<<'PHP'
        (static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3))
        PHP;

    private LaravelFile $helpers;

    public function __construct()
    {
        $this->helpers = new LaravelFile('support', 'Support', 'helpers.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->helpers->matches($filePath)
            || str_contains($contents, self::ALIAS_FRAME_MARKER)
        ) {
            return $contents;
        }

        /** @var string $patchedContents */
        $patchedContents = preg_replace_callback(
            self::CALLER_TRACE_REGEX,
            static fn (array $matches): string => $matches['leadingSpace'].self::CALLER_TRACE_WITHOUT_ALIAS,
            $contents,
            count: $count,
        );

        if (0 === $count && str_contains($contents, 'function once(')) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find how once() reads its caller in "%s". The Laravel helper once() may return the value memoized for another caller.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }
}
