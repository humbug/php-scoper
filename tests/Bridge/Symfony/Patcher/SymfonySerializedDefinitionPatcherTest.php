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

namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\ScopingContextFactory;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(SymfonySerializedDefinitionPatcher::class)]
final class SymfonySerializedDefinitionPatcherTest extends TestCase
{
    private const PARENT_TRAIT = 'vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php';
    private const RESOLVE_INSTANCEOF_CONDITIONALS_PASS = 'vendor/symfony/dependency-injection/Compiler/ResolveInstanceofConditionalsPass.php';
    private const FILE_LOADER = 'vendor/symfony/dependency-injection/Loader/FileLoader.php';
    private const CONTENTS = <<<'PHP'
        <?php

        $definition = \serialize($this->definition);
        $definition = \substr_replace($definition, '53', 2, 2);
        $definition = \substr_replace($definition, 'Child', 44, 0);

        PHP;
    private const PATCHED_CONTENTS = <<<'PHP'
        <?php

        $definition = \serialize($this->definition);
        $definition = \substr_replace($definition, '60', 2, 2);
        $definition = \substr_replace($definition, 'Child', 51, 0);

        PHP;

    /**
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_updates_the_serialized_definitions(
        string $filePath,
        string $prefix,
        SymbolsConfiguration $symbolsConfiguration,
        string $contents,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = ScopingContextFactory::create($symbolsConfiguration, $logger);

        $actual = (new SymfonySerializedDefinitionPatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'ParentTrait' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                namespace Symfony\Component\DependencyInjection\Loader\Configurator\Traits;

                use Symfony\Component\DependencyInjection\ChildDefinition;
                use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

                trait ParentTrait
                {
                    /**
                     * Sets the Definition to inherit from.
                     *
                     * @return $this
                     *
                     * @throws InvalidArgumentException when parent cannot be set
                     */
                    final public function parent(string $parent): static
                    {
                        if (!$this->allowParent) {
                            throw new InvalidArgumentException(sprintf('A parent cannot be defined when either "_instanceof" or "_defaults" are also defined for service prototype "%s".', $this->id));
                        }

                        if ($this->definition instanceof ChildDefinition) {
                            $this->definition->setParent($parent);
                        } else {
                            // cast Definition to ChildDefinition
                            $definition = serialize($this->definition);
                            $definition = substr_replace($definition, '53', 2, 2);
                            $definition = substr_replace($definition, 'Child', 44, 0);
                            $definition = unserialize($definition);

                            $this->definition = $definition->setParent($parent);
                        }

                        return $this;
                    }
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Symfony\Component\DependencyInjection\Loader\Configurator\Traits;

                use Symfony\Component\DependencyInjection\ChildDefinition;
                use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

                trait ParentTrait
                {
                    /**
                     * Sets the Definition to inherit from.
                     *
                     * @return $this
                     *
                     * @throws InvalidArgumentException when parent cannot be set
                     */
                    final public function parent(string $parent): static
                    {
                        if (!$this->allowParent) {
                            throw new InvalidArgumentException(sprintf('A parent cannot be defined when either "_instanceof" or "_defaults" are also defined for service prototype "%s".', $this->id));
                        }

                        if ($this->definition instanceof ChildDefinition) {
                            $this->definition->setParent($parent);
                        } else {
                            // cast Definition to ChildDefinition
                            $definition = serialize($this->definition);
                            $definition = substr_replace($definition, '60', 2, 2);
                            $definition = substr_replace($definition, 'Child', 51, 0);
                            $definition = unserialize($definition);

                            $this->definition = $definition->setParent($parent);
                        }

                        return $this;
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'scoped ParentTrait' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                namespace Humbug\Symfony\Component\DependencyInjection\Loader\Configurator\Traits;

                use Humbug\Symfony\Component\DependencyInjection\ChildDefinition;
                use Humbug\Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use function strlen;

                trait ParentTrait
                {
                    /**
                     * Sets the Definition to inherit from.
                     *
                     * @return $this
                     *
                     * @throws InvalidArgumentException when parent cannot be set
                     */
                    public final function parent(string $parent) : static
                    {
                        if (!$this->allowParent) {
                            throw new InvalidArgumentException(\sprintf('A parent cannot be defined when either "_instanceof" or "_defaults" are also defined for service prototype "%s".', $this->id));
                        }
                        if ($this->definition instanceof ChildDefinition) {
                            $this->definition->setParent($parent);
                        } else {
                            // cast Definition to ChildDefinition
                            $definition = \serialize($this->definition);
                            $definition = \substr_replace($definition, '53', 2, 2);
                            $definition = \substr_replace($definition, 'Child', 44, 0);
                            $definition = \unserialize($definition);
                            $this->definition = $definition->setParent($parent);
                        }
                        return $this;
                    }
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Humbug\Symfony\Component\DependencyInjection\Loader\Configurator\Traits;

                use Humbug\Symfony\Component\DependencyInjection\ChildDefinition;
                use Humbug\Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use function strlen;

                trait ParentTrait
                {
                    /**
                     * Sets the Definition to inherit from.
                     *
                     * @return $this
                     *
                     * @throws InvalidArgumentException when parent cannot be set
                     */
                    public final function parent(string $parent) : static
                    {
                        if (!$this->allowParent) {
                            throw new InvalidArgumentException(\sprintf('A parent cannot be defined when either "_instanceof" or "_defaults" are also defined for service prototype "%s".', $this->id));
                        }
                        if ($this->definition instanceof ChildDefinition) {
                            $this->definition->setParent($parent);
                        } else {
                            // cast Definition to ChildDefinition
                            $definition = \serialize($this->definition);
                            $definition = \substr_replace($definition, '60', 2, 2);
                            $definition = \substr_replace($definition, 'Child', 51, 0);
                            $definition = \unserialize($definition);
                            $this->definition = $definition->setParent($parent);
                        }
                        return $this;
                    }
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait already patched' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '60', 2, 2);
                $definition = \substr_replace($definition, 'Child', 51, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '60', 2, 2);
                $definition = \substr_replace($definition, 'Child', 51, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with a prefix that contains a namespace separator' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug\Scoped',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '67', 2, 2);
                $definition = \substr_replace($definition, 'Child', 58, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with a prefix that makes the serialized class name length a 3-digit number' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Acme\ThisPrefixIsLongEnoughToMakeTheDefinitionClass',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '105', 2, 3);
                $definition = \substr_replace($definition, 'Child', 97, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with the DependencyInjection namespace excluded' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Symfony\Component\DependencyInjection']),
            ),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with the Symfony namespace excluded' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Symfony']),
            ),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '60', 2, 2);
                $definition = \substr_replace($definition, 'Child', 51, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with the DependencyInjection namespace excluded by a regex' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(namespaceRegexes: ['/^Symfony\\\Component\\\DependencyInjection$/']),
            ),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with the Definition classes excluded' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create([
                    'Symfony\Component\DependencyInjection\Definition',
                    'Symfony\Component\DependencyInjection\ChildDefinition',
                ]),
            ),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait with the Definition classes exposed' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create([
                    'Symfony\Component\DependencyInjection\Definition',
                    'Symfony\Component\DependencyInjection\ChildDefinition',
                ]),
            ),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);
                $definition = \substr_replace($definition, 'Child', 44, 0);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '60', 2, 2);
                $definition = \substr_replace($definition, 'Child', 51, 0);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ParentTrait without the cast' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \unserialize(\serialize($this->definition));

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \unserialize(\serialize($this->definition));

                PHP,
            'expectedWarnings' => [
                'Could not find where "vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php" handles a serialized Definition. The Symfony services that have a parent or an "_instanceof" condition, or that are loaded from a directory, may not be loaded correctly.',
            ],
        ];

        yield 'ParentTrait with the length of the cast but not its offset' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '53', 2, 2);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($this->definition);
                $definition = \substr_replace($definition, '60', 2, 2);

                PHP,
            'expectedWarnings' => [
                'Could not find where "vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php" handles a serialized Definition. The Symfony services that have a parent or an "_instanceof" condition, or that are loaded from a directory, may not be loaded correctly.',
            ],
        ];

        yield 'ResolveInstanceofConditionalsPass' => [
            'filePath' => self::RESOLVE_INSTANCEOF_CONDITIONALS_PASS,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = \serialize($definition);
                if (Definition::class === $abstract::class) {
                    // cast Definition to ChildDefinition
                    $definition = \substr_replace($definition, '53', 2, 2);
                    $definition = \substr_replace($definition, 'Child', 44, 0);
                }
                /** @var ChildDefinition $definition */
                $definition = \unserialize($definition, ['allowed_classes' => \true]);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \serialize($definition);
                if (Definition::class === $abstract::class) {
                    // cast Definition to ChildDefinition
                    $definition = \substr_replace($definition, '60', 2, 2);
                    $definition = \substr_replace($definition, 'Child', 51, 0);
                }
                /** @var ChildDefinition $definition */
                $definition = \unserialize($definition, ['allowed_classes' => \true]);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'ResolveInstanceofConditionalsPass without serialization (Symfony 8.2)' => [
            'filePath' => self::RESOLVE_INSTANCEOF_CONDITIONALS_PASS,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $definition = new ChildDefinition($parent);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = new ChildDefinition($parent);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'FileLoader' => [
            'filePath' => self::FILE_LOADER,
            'prefix' => 'Humbug\Scoped',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:62:"Humbug\Scoped\Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:67:"Humbug\Scoped\Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'FileLoader with the Definition class excluded' => [
            'filePath' => self::FILE_LOADER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['Symfony\Component\DependencyInjection\Definition']),
            ),
            'contents' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:60:"Humbug\Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'FileLoader with the Definition class exposed' => [
            'filePath' => self::FILE_LOADER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Symfony\Component\DependencyInjection\Definition']),
            ),
            'contents' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                $serialized = \serialize($prototype);

                // avoid deep cloning if no definitions are nested
                if (\strpos($serialized, 'O:55:"Humbug\Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:60:"Humbug\Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'FileLoader without serialization (Symfony 8.2)' => [
            'filePath' => self::FILE_LOADER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $this->container->setDefinition($id, $definition);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $this->container->setDefinition($id, $definition);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'FileLoader without the serialized class names' => [
            'filePath' => self::FILE_LOADER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $isDefinition = \strpos(\serialize($prototype), Definition::class);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $isDefinition = \strpos(\serialize($prototype), Definition::class);

                PHP,
            'expectedWarnings' => [
                'Could not find where "vendor/symfony/dependency-injection/Loader/FileLoader.php" handles a serialized Definition. The Symfony services that have a parent or an "_instanceof" condition, or that are loaded from a directory, may not be loaded correctly.',
            ],
        ];
    }

    #[DataProvider('filePathProvider')]
    public function test_it_patches_the_files_of_the_split_packages_and_of_the_monorepo(
        string $filePath,
        string $expected,
    ): void {
        $actual = (new SymfonySerializedDefinitionPatcher())->__invoke(
            $filePath,
            'Humbug',
            self::CONTENTS,
            ScopingContextFactory::create(),
        );

        self::assertSame($expected, $actual);
    }

    public static function filePathProvider(): iterable
    {
        yield 'ParentTrait, relative to the vendor directory' => [
            'filePath' => 'symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'ParentTrait in the monorepo' => [
            'filePath' => 'src/Symfony/Component/DependencyInjection/Loader/Configurator/Traits/ParentTrait.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'ParentTrait in the monorepo installed as symfony/symfony' => [
            'filePath' => 'vendor/symfony/symfony/src/Symfony/Component/DependencyInjection/Loader/Configurator/Traits/ParentTrait.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'ResolveInstanceofConditionalsPass, absolute path' => [
            'filePath' => '/path/to/project/vendor/symfony/dependency-injection/Compiler/ResolveInstanceofConditionalsPass.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'FileLoader, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\symfony\dependency-injection\Loader\FileLoader.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'FileLoader in the monorepo, Windows path' => [
            'filePath' => 'C:\path\to\project\src\Symfony\Component\DependencyInjection\Loader\FileLoader.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'path within the package only' => [
            'filePath' => 'Loader/FileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'package without the vendor directory' => [
            'filePath' => 'dependency-injection/Loader/FileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'component directory without the monorepo directory' => [
            'filePath' => 'DependencyInjection/Loader/FileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'package of another vendor' => [
            'filePath' => 'vendor/acme/dependency-injection/Loader/FileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'vendor name with a prefix' => [
            'filePath' => 'vendor/acmesymfony/dependency-injection/Loader/FileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'other file of the package' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/XmlFileLoader.php',
            'expected' => self::CONTENTS,
        ];

        yield 'file name with a suffix' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php.dist',
            'expected' => self::CONTENTS,
        ];
    }
}
