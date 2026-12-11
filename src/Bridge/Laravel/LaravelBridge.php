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

namespace Humbug\PhpScoper\Bridge\Laravel;

use Humbug\PhpScoper\Bridge\Bridge;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelClassAliasPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelConsoleComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDatabaseNamespacePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDynamicComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelGeneratedCodePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelOncePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelProviderPartitionPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelQueuedJobHandlerPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelRealTimeFacadePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelSerializedClosurePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Scoper\BladeScoper;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;

/**
 * @see https://laravel.com
 *
 * @internal
 */
final readonly class LaravelBridge implements Bridge
{
    public function createPatchers(): array
    {
        return [
            new LaravelConsoleComponentPatcher(),
            new LaravelDatabaseNamespacePatcher(),
            new LaravelClassAliasPatcher(),
            new LaravelRealTimeFacadePatcher(),
            new LaravelSerializedClosurePatcher(),
            new LaravelProviderPartitionPatcher(),
            new LaravelQueuedJobHandlerPatcher(),
            new LaravelOncePatcher(),
            new LaravelGeneratedCodePatcher(),
            new LaravelDynamicComponentPatcher(),
        ];
    }

    public function createScoper(
        Scoper $decoratedScoper,
        string $prefix,
        SymbolReflector $symbolReflector,
        SymbolRecorder $symbolRecorder,
    ): Scoper {
        return new BladeScoper($decoratedScoper, $prefix, $symbolReflector);
    }

    public function createComposerFileScopers(
        string $prefix,
        SymbolReflector $symbolReflector,
    ): array {
        return [
            new LaravelComposerFileScoper($prefix, $symbolReflector),
        ];
    }
}
