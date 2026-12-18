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

namespace Humbug\PhpScoper\Bridge\Laravel\Scoper;

use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeTemplatePrefixer;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function preg_match;

/**
 * Scopes the Blade templates, which the PHP scoper would otherwise scope as
 * PHP files: a template never gets a namespace statement.
 *
 * @internal
 */
final readonly class BladeScoper implements Scoper
{
    private const BLADE_EXTENSION_REGEX = '/\.blade\.php$/i';

    private BladeTemplatePrefixer $templatePrefixer;

    public function __construct(
        private Scoper $decoratedScoper,
        string $prefix,
        SymbolReflector $symbolReflector,
    ) {
        $this->templatePrefixer = new BladeTemplatePrefixer($prefix, $symbolReflector);
    }

    public function scope(string $filePath, string $contents): string
    {
        return 1 === preg_match(self::BLADE_EXTENSION_REGEX, $filePath)
            ? $this->templatePrefixer->prefix($contents)
            : $this->decoratedScoper->scope($filePath, $contents);
    }
}
