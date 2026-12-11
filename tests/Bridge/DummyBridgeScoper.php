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

use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;

final readonly class DummyBridgeScoper implements Scoper
{
    public function __construct(
        public string $bridgeName,
        public Scoper $decoratedScoper,
        public string $prefix,
        public SymbolReflector $symbolReflector,
        public SymbolRecorder $symbolRecorder,
    ) {
    }

    public function scope(string $filePath, string $contents): string
    {
        return $this->decoratedScoper->scope($filePath, $contents);
    }
}
