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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\Reflector\SymbolReflector;
use function func_get_args;
use function preg_match as native_preg_match;

/**
 * Scopes the YAML files, e.g. the Symfony configuration files.
 *
 * @internal
 */
final readonly class YamlScoper implements Scoper
{
    private const YAML_EXTENSION_PATTERN = '/\.ya?ml$/i';

    private ClassNamePrefixer $classNamePrefixer;

    public function __construct(
        private Scoper $decoratedScoper,
        string $prefix,
        SymbolReflector $symbolReflector,
    ) {
        $this->classNamePrefixer = new ClassNamePrefixer($prefix, $symbolReflector);
    }

    public function scope(string $filePath, string $contents): string
    {
        if (1 !== native_preg_match(self::YAML_EXTENSION_PATTERN, $filePath)) {
            return $this->decoratedScoper->scope(...func_get_args());
        }

        return $this->classNamePrefixer->prefix(
            $contents,
            YamlLexer::lex($contents),
        );
    }
}
