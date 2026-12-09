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

namespace Humbug\PhpScoper\Scoper;

use Humbug\PhpScoper\Symbol\SymbolReflector;
use PhpParser\PhpVersion;

final readonly class ScopingContext
{
    /**
     * @internal
     */
    public function __construct(
        private PhpVersion $phpVersion,
        private SymbolReflector $symbolReflector,
    ) {
    }

    public function getPhpVersion(): PhpVersion
    {
        return $this->phpVersion;
    }

    public function getSymbolReflector(): SymbolReflector
    {
        return $this->symbolReflector;
    }
}
