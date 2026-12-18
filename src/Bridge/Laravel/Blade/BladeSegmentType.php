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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

/**
 * @internal
 */
enum BladeSegmentType
{
    /**
     * Anything which is not known to be code: markup, comments, verbatim
     * blocks, escaped constructs and the delimiters of the code regions.
     */
    case Text;

    /**
     * PHP code without tags: the contents of an echo, of a `@php` block or of
     * a bound component attribute, the arguments of a directive.
     */
    case Php;

    /**
     * PHP code with its opening tag and, unless the template ends before, its
     * closing tag.
     */
    case TaggedPhp;

    /**
     * The arguments of the `@use` directive, which are not PHP code.
     */
    case UseArguments;
}
