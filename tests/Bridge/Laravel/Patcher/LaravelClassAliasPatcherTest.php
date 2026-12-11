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

use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(LaravelClassAliasPatcher::class)]
#[CoversClass(LaravelFile::class)]
final class LaravelClassAliasPatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_makes_the_alias_loader_resolve_the_prefixed_aliases(
        string $filePath,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelClassAliasPatcher())->__invoke($filePath, 'Humbug', $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'Laravel 12 and 13' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    public function load($alias)
                    {
                        if (static::$facadeNamespace && str_starts_with($alias, static::$facadeNamespace)) {
                            $this->loadFacade($alias);

                            return true;
                        }

                        if (isset($this->aliases[$alias])) {
                            return class_alias($this->aliases[$alias], $alias);
                        }
                    }
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                class AliasLoader
                {
                    public function load($alias)
                    {
                        if (static::$facadeNamespace && str_starts_with($alias, static::$facadeNamespace)) {
                            $this->loadFacade($alias);

                            return true;
                        }

                        $unprefixedAlias = \substr($alias, 7);

                        if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                            return \class_alias($this->aliases[$unprefixedAlias], $alias);
                        }

                        if (isset($this->aliases[$alias])) {
                            return class_alias($this->aliases[$alias], $alias);
                        }
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'other formatting' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                if ( isset( $this->aliases[ $alias ] ) )
                {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $unprefixedAlias = \substr($alias, 7);

                if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                    return \class_alias($this->aliases[$unprefixedAlias], $alias);
                }

                if ( isset( $this->aliases[ $alias ] ) )
                {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'file with the path of a split package, which the component does not have' => [
            'filePath' => 'vendor/illuminate/foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'framework namespace excluded: the scoped code may still use a prefixed alias' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'excludedNamespaces' => ['Illuminate'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $unprefixedAlias = \substr($alias, 7);

                if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                    return \class_alias($this->aliases[$unprefixedAlias], $alias);
                }

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already patched' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                $unprefixedAlias = \substr($alias, 7);

                if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                    return \class_alias($this->aliases[$unprefixedAlias], $alias);
                }

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $unprefixedAlias = \substr($alias, 7);

                if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                    return \class_alias($this->aliases[$unprefixedAlias], $alias);
                }

                if (isset($this->aliases[$alias])) {
                    return class_alias($this->aliases[$alias], $alias);
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'alias lookup not found' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php',
            'contents' => <<<'PHP'
                <?php

                if ($this->hasAlias($alias)) {
                    return class_alias($this->getAlias($alias), $alias);
                }

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                if ($this->hasAlias($alias)) {
                    return class_alias($this->getAlias($alias), $alias);
                }

                PHP,
            'expectedWarnings' => [
                'Could not find where the class aliases are loaded in "vendor/laravel/framework/src/Illuminate/Foundation/AliasLoader.php". The Laravel class aliases, e.g. "Str", may not be found by the scoped code.',
            ],
        ];
    }
}
