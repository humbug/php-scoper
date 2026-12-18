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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\Bridge\Laravel\Quoting;
use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use Humbug\PhpScoper\PhpParser\NamePrefix;
use function preg_replace_callback;
use function sprintf;

/**
 * Prefixes the classes referenced by the PHP code which the Blade compilers
 * write in the compiled views, e.g. `"<?php echo \Illuminate\Support\Arr::toCssClasses…"`.
 * A class reference is a name followed by `::` or preceded by `new` or
 * `instanceof`. It is made fully qualified since the compiled code may end up
 * in any namespace.
 *
 * @internal
 */
final readonly class LaravelGeneratedCodePatcher implements Patcher
{
    private const CLASS_REFERENCE_REGEX = '/(?:(?<keyword>(?<![\w$\\\])(?:new|instanceof)\s+)|(?<![\w$\\\]))(?<class>'.QuotedName::QUALIFIED_NAME_REGEX.')(?<static>\s*::)?/';

    private LaravelDirectory $compilers;

    /**
     * @var list<LaravelFile>
     */
    private array $filesWithClassReferences;

    public function __construct()
    {
        $this->compilers = new LaravelDirectory('view', 'View', 'Compilers');
        $this->filesWithClassReferences = [
            new LaravelFile('view', 'View', 'Compilers/BladeCompiler.php'),
            new LaravelFile('view', 'View', 'Compilers/ComponentTagCompiler.php'),
            new LaravelFile('view', 'View', 'Compilers/Concerns/CompilesAuthorizations.php'),
            new LaravelFile('view', 'View', 'Compilers/Concerns/CompilesClasses.php'),
            new LaravelFile('view', 'View', 'Compilers/Concerns/CompilesComponents.php'),
            new LaravelFile('view', 'View', 'Compilers/Concerns/CompilesLayouts.php'),
            new LaravelFile('view', 'View', 'Compilers/Concerns/CompilesStyles.php'),
            new LaravelFile('view', 'View', 'DynamicComponent.php'),
            new LaravelFile('mail', 'Mail', 'Markdown.php'),
        ];
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        $hasClassReferences = $this->hasClassReferences($filePath);

        if (!$hasClassReferences && !$this->compilers->contains($filePath)) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();
        $count = 0;

        $patchedContents = PhpStringLiterals::map(
            $contents,
            static function (string $literal, Quoting $quoting) use ($prefix, $symbolReflector, &$count): string {
                return (string) preg_replace_callback(
                    self::CLASS_REFERENCE_REGEX,
                    static function (array $matches) use ($prefix, $symbolReflector, $quoting, &$count): string {
                        $keyword = $matches['keyword'];
                        $static = $matches['static'] ?? '';

                        if ('' === $keyword && '' === $static) {
                            return $matches[0];
                        }

                        ++$count;

                        $class = $matches['class'];
                        $resolvedClass = QuotedName::resolve($class);

                        $prefixedClass = NamePrefix::isPrefixed($resolvedClass, $prefix) || $symbolReflector->isClassExcluded($resolvedClass)
                            ? $class
                            : QuotedName::prefix($class, $prefix, $quoting, true);

                        return $keyword.$prefixedClass.$static;
                    },
                    $literal,
                );
            },
        );

        if ($hasClassReferences && 0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find a class referenced by the PHP code generated in "%s". The Laravel views may fail with "Class "Illuminate\..." not found".',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private function hasClassReferences(string $filePath): bool
    {
        foreach ($this->filesWithClassReferences as $file) {
            if ($file->matches($filePath)) {
                return true;
            }
        }

        return false;
    }
}
