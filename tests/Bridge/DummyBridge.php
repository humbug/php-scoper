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

namespace Humbug\PhpScoper\Bridge;

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Scoper\Composer\ComposerFileScoper;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;

final readonly class DummyBridge implements Bridge
{
    /**
     * @param list<Patcher>            $patchers
     * @param list<ComposerFileScoper> $composerFileScopers
     */
    public function __construct(
        private string $name = 'dummy',
        private array $patchers = [],
        private array $composerFileScopers = [],
    ) {
    }

    public function createPatchers(): array
    {
        return $this->patchers;
    }

    public function createScoper(
        Scoper $decoratedScoper,
        string $prefix,
        SymbolReflector $symbolReflector,
        SymbolRecorder $symbolRecorder,
    ): Scoper {
        return new DummyBridgeScoper(
            $this->name,
            $decoratedScoper,
            $prefix,
            $symbolReflector,
            $symbolRecorder,
        );
    }

    public function createComposerFileScopers(
        string $prefix,
        SymbolReflector $symbolReflector,
    ): array {
        return $this->composerFileScopers;
    }
}
