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

use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use function preg_quote;
use function preg_replace;
use function sprintf;
use function str_contains;

/**
 * Removes the namespace statement and the dangling opening tag which the PHP
 * scoper adds to the Blade template of the dynamic component: the template is
 * a nowdoc starting with PHP code, which is scoped like a PHP file.
 *
 * @internal
 */
final readonly class LaravelDynamicComponentPatcher implements Patcher
{
    private const TEMPLATE_ANCHOR = '<x-{{ component }}';

    private LaravelFile $dynamicComponent;

    public function __construct()
    {
        $this->dynamicComponent = new LaravelFile('view', 'View', 'DynamicComponent.php');
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->dynamicComponent->matches($filePath)) {
            return $contents;
        }

        $namespaceStatementRegex = sprintf(
            '/(<\?php\s+)namespace\s+%s\s*;\s*/',
            preg_quote($prefix, '/'),
        );
        $count = 0;

        $patchedContents = PhpStringLiterals::map(
            $contents,
            static function (string $literal) use ($namespaceStatementRegex, &$count): string {
                if (!str_contains($literal, self::TEMPLATE_ANCHOR)) {
                    return $literal;
                }

                ++$count;

                return (string) preg_replace(
                    [$namespaceStatementRegex, '/<\?php[ \t]*(\R?)$/D'],
                    ['$1', '$1'],
                    $literal,
                );
            },
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the template of the dynamic component in "%s". The Laravel "<x-dynamic-component>" tag may fail with "Class "%s\%s\Illuminate\View\AnonymousComponent" not found".',
                    $filePath,
                    $prefix,
                    $prefix,
                ),
            );
        }

        return $patchedContents;
    }
}
