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
use function preg_replace_callback;
use function sprintf;
use function strlen;

/**
 * Updates the serialization headers, e.g.
 * `O:47:"Laravel\SerializableClosure\SerializableClosure`, by which the
 * router recognizes the serialized closure of a cached route: the class name
 * is prefixed and its length follows.
 *
 * @internal
 */
final readonly class LaravelSerializedClosurePatcher implements Patcher
{
    private const SERIALIZED_CLOSURE_HEADER_REGEX = '/O:\d+:"(?<class>'.NameInString::LEADING_NAMESPACES_REGEX.'Laravel\\\{1,2}SerializableClosure\\\{1,2}(?:Unsigned)?SerializableClosure)\b/';

    /**
     * @var list<LaravelFile>
     */
    private array $files;

    public function __construct()
    {
        $this->files = [
            new LaravelFile('routing', 'Routing', 'Route.php'),
            new LaravelFile('routing', 'Routing', 'RouteAction.php'),
        ];
    }

    public function __invoke(string $filePath, string $prefix, string $contents, ScopingContext $context): string
    {
        if (!$this->isSupportedFile($filePath)) {
            return $contents;
        }

        $symbolReflector = $context->getSymbolReflector();

        $patchedContents = (string) preg_replace_callback(
            self::SERIALIZED_CLOSURE_HEADER_REGEX,
            static function (array $matches) use ($prefix, $symbolReflector): string {
                $class = NameInString::prefixClass($matches['class'], $prefix, $symbolReflector);

                return sprintf(
                    'O:%d:"%s',
                    strlen(NameInString::resolve($class)),
                    $class,
                );
            },
            $contents,
            count: $count,
        );

        if (0 === $count) {
            $context->getLogger()->warning(
                sprintf(
                    'Could not find the header of a serialized closure in "%s". The closures of the Laravel routes may not be loaded from the route cache.',
                    $filePath,
                ),
            );
        }

        return $patchedContents;
    }

    private function isSupportedFile(string $filePath): bool
    {
        foreach ($this->files as $file) {
            if ($file->matches($filePath)) {
                return true;
            }
        }

        return false;
    }
}
