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

use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function array_merge;

/**
 * Prefixes the names referenced by the code of a Blade template. Everything
 * else is left as it is.
 *
 * @internal
 */
final readonly class BladeTemplatePrefixer
{
    private BladePhpPrefixer $phpPrefixer;
    private BladeUseDirectivePrefixer $useDirectivePrefixer;

    public function __construct(
        string $prefix,
        SymbolReflector $symbolReflector,
    ) {
        $symbolPrefixer = new BladeSymbolPrefixer($prefix, $symbolReflector);

        $this->phpPrefixer = new BladePhpPrefixer($symbolPrefixer);
        $this->useDirectivePrefixer = new BladeUseDirectivePrefixer($symbolPrefixer);
    }

    public function prefix(string $template): string
    {
        $segments = BladeLexer::lex($template);
        $importedAliases = [];

        foreach ($segments as $segment) {
            $importedAliases[] = match ($segment->type) {
                BladeSegmentType::Text => [],
                BladeSegmentType::Php => $this->phpPrefixer->findImportedAliases($segment->contents, false),
                BladeSegmentType::TaggedPhp => $this->phpPrefixer->findImportedAliases($segment->contents, true),
                BladeSegmentType::UseArguments => BladeUseDirectivePrefixer::findImportedAliases($segment->contents),
            };
        }

        $importedAliases = array_merge(...$importedAliases);
        $prefixedTemplate = '';

        foreach ($segments as $segment) {
            $prefixedTemplate .= match ($segment->type) {
                BladeSegmentType::Text => $segment->contents,
                BladeSegmentType::Php => $this->phpPrefixer->prefix($segment->contents, false, $importedAliases),
                BladeSegmentType::TaggedPhp => $this->phpPrefixer->prefix($segment->contents, true, $importedAliases),
                BladeSegmentType::UseArguments => $this->useDirectivePrefixer->prefix($segment->contents),
            };
        }

        return $prefixedTemplate;
    }
}
