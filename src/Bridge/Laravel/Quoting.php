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

/**
 * How the text of a PHP string literal is interpreted.
 *
 * @internal
 */
enum Quoting
{
    case SingleQuoted;

    /**
     * Double-quoted string or heredoc.
     */
    case Interpolated;

    /**
     * Nowdoc or text which is not a PHP string, in which a backslash is never
     * an escape character.
     */
    case Raw;
}
