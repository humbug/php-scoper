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

namespace Humbug\PhpScoper\PhpParser;

use Humbug\PhpScoper\NotInstantiable;
use PhpParser\Node\Name;
use function explode;
use function trim;

final class NamePrefix
{
    use NotInstantiable;

    /**
     * Tells whether the first namespace segment of the name is the prefix.
     */
    public static function isPrefixed(Name|string|null $name, string $prefix): bool
    {
        if (null === $name) {
            return false;
        }

        $nameParts = explode('\\', trim((string) $name, '\\'));

        return $prefix === $nameParts[0];
    }
}
