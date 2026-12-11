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

use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(SymfonyClassNameLengthPatcher::class)]
#[CoversClass(SymfonyFile::class)]
final class SymfonyClassNameLengthPatcherTest extends TestCase
{
    private const PARENT_TRAIT = 'vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php';
    private const RESOLVE_INSTANCEOF_CONDITIONALS_PASS = 'vendor/symfony/dependency-injection/Compiler/ResolveInstanceofConditionalsPass.php';
    private const PHP_FILE_LOADER = 'vendor/symfony/dependency-injection/Loader/PhpFileLoader.php';

    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedNamespaceRegexes
     * @param list<string> $excludedClasses
     * @param list<string> $exposedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_updates_the_lengths_computed_from_the_symfony_class_names(
        string $filePath,
        string $prefix,
        array $excludedNamespaces,
        string $contents,
        string $expected,
        array $expectedWarnings,
        array $excludedNamespaceRegexes = [],
        array $excludedClasses = [],
        array $exposedClasses = [],
    ): void {
        $logger = new RecordingLogger();
        $context = SymfonyPatcherContextFactory::create(
            $excludedNamespaces,
            $logger,
            $excludedNamespaceRegexes,
            $excludedClasses,
            $exposedClasses,
        );

        $actual = (new SymfonyClassNameLengthPatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'ParentTrait' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => ['Symfony\Component\DependencyInjection'],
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
            'excludedNamespaces' => ['Symfony'],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaceRegexes' => ['/^Symfony\\\Component\\\DependencyInjection$/'],
        ];

        yield 'ParentTrait with the Definition classes excluded' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
            'excludedClasses' => [
                'Symfony\Component\DependencyInjection\Definition',
                'Symfony\Component\DependencyInjection\ChildDefinition',
            ],
        ];

        yield 'ParentTrait with the Definition classes exposed' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
            'exposedClasses' => [
                'Symfony\Component\DependencyInjection\Definition',
                'Symfony\Component\DependencyInjection\ChildDefinition',
            ],
        ];

        yield 'ParentTrait without the cast' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $definition = \unserialize(\serialize($this->definition));

                PHP,
            'expected' => <<<'PHP'
                <?php

                $definition = \unserialize(\serialize($this->definition));

                PHP,
            'expectedWarnings' => [
                'Could not find the cast of a Definition into a ChildDefinition in "vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php". The Symfony services that have a parent or an "_instanceof" condition may not be loaded correctly.',
            ],
        ];

        yield 'ParentTrait with the length of the cast but not its offset' => [
            'filePath' => self::PARENT_TRAIT,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
                'Could not find the cast of a Definition into a ChildDefinition in "vendor/symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php". The Symfony services that have a parent or an "_instanceof" condition may not be loaded correctly.',
            ],
        ];

        yield 'ResolveInstanceofConditionalsPass' => [
            'filePath' => self::RESOLVE_INSTANCEOF_CONDITIONALS_PASS,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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

        yield 'PhpFileLoader' => [
            'filePath' => self::PHP_FILE_LOADER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    if (!\str_starts_with($namespace, 'Humbug\Symfony\Config\\')) {
                        throw new InvalidArgumentException(\sprintf('Could not find or generate class "%s".', $namespace));
                    }
                    $alias = Container::underscore(\substr($namespace, 15, -6));
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    if (!\str_starts_with($namespace, 'Humbug\Symfony\Config\\')) {
                        throw new InvalidArgumentException(\sprintf('Could not find or generate class "%s".', $namespace));
                    }
                    $alias = Container::underscore(\substr($namespace, 22, -6));
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'PhpFileLoader with the Symfony\Config namespace excluded' => [
            'filePath' => self::PHP_FILE_LOADER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => ['Symfony\Config'],
            'contents' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore(\substr($namespace, 15, -6));
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore(\substr($namespace, 15, -6));
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'PhpFileLoader with the Symfony\Config namespace excluded by a regex' => [
            'filePath' => self::PHP_FILE_LOADER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore(\substr($namespace, 15, -6));
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore(\substr($namespace, 15, -6));
                }

                PHP,
            'expectedWarnings' => [],
            'excludedNamespaceRegexes' => ['/^Symfony\\\Config$/'],
        ];

        yield 'PhpFileLoader without the alias computation' => [
            'filePath' => self::PHP_FILE_LOADER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore($namespace::ALIAS);
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                function configBuilder(string $namespace): ConfigBuilderInterface
                {
                    $alias = Container::underscore($namespace::ALIAS);
                }

                PHP,
            'expectedWarnings' => [
                'Could not find where the config builder class name is read in "vendor/symfony/dependency-injection/Loader/PhpFileLoader.php". The Symfony config builders may not be loaded correctly.',
            ],
        ];

        yield 'PhpFileLoader without config builders (Symfony 8.2)' => [
            'filePath' => self::PHP_FILE_LOADER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $this->container->setParameter('.container.known_envs', \array_keys($knownEnvs + [\substr($namespace, 5) => \true]));

                PHP,
            'expected' => <<<'PHP'
                <?php

                $this->container->setParameter('.container.known_envs', \array_keys($knownEnvs + [\substr($namespace, 5) => \true]));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'unsupported file' => [
            'filePath' => 'vendor/acme/dependency-injection/Loader/Configurator/Traits/ParentTrait.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
    }
}
