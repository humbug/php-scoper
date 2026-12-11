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

namespace Humbug\PhpScoper\Configuration;

use Fidry\FileSystem\FS;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelClassAliasPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelConsoleComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDatabaseNamespacePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelDynamicComponentPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelGeneratedCodePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelOncePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelProviderPartitionPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelQueuedJobHandlerPatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelRealTimeFacadePatcher;
use Humbug\PhpScoper\Bridge\Laravel\Patcher\LaravelSerializedClosurePatcher;
use Humbug\PhpScoper\Bridge\Symfony\Patcher\SymfonyParentTraitPatcher;
use Humbug\PhpScoper\Bridge\Symfony\Patcher\SymfonyPatcher;
use Humbug\PhpScoper\Configuration\Throwable\InvalidConfigurationValue;
use Humbug\PhpScoper\Configuration\Throwable\UnknownConfigurationKey;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\FileSystemTestCase;
use Humbug\PhpScoper\Patcher\PatcherChain;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PhpParser\PhpVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Filesystem\Path;
use function array_keys;
use function Safe\touch;
use function sprintf;
use function var_export;
use const DIRECTORY_SEPARATOR;

/**
 * @internal
 */
#[CoversClass(ConfigurationFactory::class)]
class ConfigurationFactoryTest extends FileSystemTestCase
{
    private ConfigurationFactory $configFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configFactory = (new Container())->getConfigurationFactory();
    }

    public function test_it_can_be_created_without_a_file(): void
    {
        $configuration = $this->configFactory->create();

        self::assertSame([], $configuration->getExcludedFilesWithContents());
        self::assertEquals(
            SymbolsConfiguration::create(),
            $configuration->getSymbolsConfiguration(),
        );
        self::assertNull($configuration->getPath());
        self::assertMatchesRegularExpression('/_PhpScoper[a-z\d]{12}/', $configuration->getPrefix());
        self::assertSame([], $configuration->getFilesWithContents());
        self::assertEquals(
            new PatcherChain([
                new SymfonyParentTraitPatcher(),
                new SymfonyPatcher(),
                new LaravelConsoleComponentPatcher(),
                new LaravelDatabaseNamespacePatcher(),
                new LaravelClassAliasPatcher(),
                new LaravelRealTimeFacadePatcher(),
                new LaravelSerializedClosurePatcher(),
                new LaravelProviderPartitionPatcher(),
                new LaravelQueuedJobHandlerPatcher(),
                new LaravelOncePatcher(),
                new LaravelGeneratedCodePatcher(),
                new LaravelDynamicComponentPatcher(),
            ]),
            $configuration->getPatcher(),
        );
        self::assertTrue($configuration->shouldPreserveFormatting());
    }

    public function test_it_cannot_create_a_configuration_with_an_invalid_key(): void
    {
        self::dumpStandardConfigFile(
            <<<'PHP'
                <?php

                return [
                    'unknown key' => 'val',
                ];
                PHP,
        );

        $this->expectException(UnknownConfigurationKey::class);
        $this->expectExceptionMessage('Invalid configuration key value "unknown key" found.');

        $this->createConfigFromStandardFile();
    }

    public function test_it_can_create_a_complete_configuration(): void
    {
        self::dumpStandardConfigFile(
            <<<'PHP'
                <?php

                return [
                    'prefix' => 'MyPrefix',
                    'php-version' => '7.2',
                    'preserve-formatting' => false,
                    'output-dir' => 'dist',
                    'exclude-files' => ['file1', 'file2'],
                    'patchers' => [],
                    'finders' => [],

                    'expose-global-constants' => false,
                    'expose-global-classes' => false,
                    'expose-global-functions' => false,
                    'expose-namespaces' => ['PHPUnit\Runner'],
                    'expose-constants' => [],
                    'expose-classes' => [],
                    'expose-functions' => [],

                    'exclude-namespaces' => ['PHPUnit\Runner'],
                    'exclude-constants' => [],
                    'exclude-classes' => [],
                    'exclude-functions' => [],
                ];
                PHP,
        );
        touch('file1');

        $rawConfig = include $this->tmp.DIRECTORY_SEPARATOR.'scoper.inc.php';

        self::assertEqualsCanonicalizing(
            ConfigurationKeys::KEYWORDS,
            array_keys($rawConfig),
            'The complete config must contain all the known configuration keys',
        );

        $configuration = $this->createConfigFromStandardFile();

        ConfigurationTest::assertStateIs(
            configuration: $configuration,
            expectedPath: $this->tmp.DIRECTORY_SEPARATOR.'scoper.inc.php',
            expectedOutputDir: $this->tmp.DIRECTORY_SEPARATOR.'dist',
            expectedPrefix: 'MyPrefix',
            expectedPhpVersion: PhpVersion::fromComponents(7, 2),
            expectedFilesWithContents: [],
            expectedExcludedFilesWithContents: [
                $this->tmp.DIRECTORY_SEPARATOR.'file1' => [
                    $this->tmp.DIRECTORY_SEPARATOR.'file1',
                    '',
                ],
            ],
            expectedPatcher: new PatcherChain([
                new SymfonyParentTraitPatcher(),
                new SymfonyPatcher(),
                new LaravelConsoleComponentPatcher(),
                new LaravelDatabaseNamespacePatcher(),
                new LaravelClassAliasPatcher(),
                new LaravelRealTimeFacadePatcher(),
                new LaravelSerializedClosurePatcher(),
                new LaravelProviderPartitionPatcher(),
                new LaravelQueuedJobHandlerPatcher(),
                new LaravelOncePatcher(),
                new LaravelGeneratedCodePatcher(),
                new LaravelDynamicComponentPatcher(),
            ]),
            expectedSymbolsConfiguration: SymbolsConfiguration::create(
                exposeGlobalConstants: false,
                exposeGlobalClasses: false,
                exposeGlobalFunctions: false,
                excludedNamespaces: NamespaceRegistry::create(
                    ['PHPUnit\Runner'],
                ),
                exposedNamespaces: NamespaceRegistry::create(
                    ['PHPUnit\Runner'],
                ),
                exposedClasses: SymbolRegistry::create(),
                exposedFunctions: SymbolRegistry::create(),
                exposedConstants: SymbolRegistry::createForConstants(),
            ),
            expectedPreserveFormatting: false,
        );
    }

    public function test_it_cannot_create_a_configuration_with_a_non_boolean_preserve_formatting(): void
    {
        self::dumpStandardConfigFile(
            <<<'PHP'
                <?php

                return [
                    'preserve-formatting' => 'yes',
                ];
                PHP,
        );

        $this->expectException(InvalidConfigurationValue::class);
        $this->expectExceptionMessage('Expected the preserve formatting setting to be a boolean, got "string" instead.');

        $this->createConfigFromStandardFile();
    }

    /**
     * @param string|null $expectedOutputDir Path relative to the test directory, which is the working directory.
     */
    #[DataProvider('outputDirProvider')]
    public function test_the_output_dir_is_relative_to_the_config_file_directory(
        ?string $outputDir,
        ?string $expectedOutputDir,
    ): void {
        self::dumpConfigFileInSubdirectory($outputDir);

        $configuration = $this->createConfigFromSubdirectoryFile();

        self::assertSame(
            null === $expectedOutputDir
                ? null
                : Path::join($this->tmp, $expectedOutputDir),
            $configuration->getOutputDir(),
        );
    }

    public static function outputDirProvider(): iterable
    {
        yield 'no output dir' => [null, null];

        yield 'blank output dir' => [' ', null];

        yield 'relative output dir' => ['dist', 'config/dist'];

        yield 'relative output dir in a parent directory' => ['../dist', 'dist'];

        yield 'relative output dir with a dot segment and a trailing slash' => ['./dist/', 'config/dist'];
    }

    public function test_an_absolute_output_dir_is_kept_as_is(): void
    {
        $outputDir = $this->tmp.DIRECTORY_SEPARATOR.'dist';

        self::dumpConfigFileInSubdirectory($outputDir);

        $configuration = $this->createConfigFromSubdirectoryFile();

        self::assertSame(Path::canonicalize($outputDir), $configuration->getOutputDir());
    }

    private static function dumpConfigFileInSubdirectory(?string $outputDir): void
    {
        FS::dumpFile(
            'config/scoper.inc.php',
            sprintf(
                <<<'PHP'
                    <?php

                    return ['output-dir' => %s];
                    PHP,
                var_export($outputDir, true),
            ),
        );
    }

    private function createConfigFromSubdirectoryFile(): Configuration
    {
        return $this->configFactory->create(
            $this->tmp.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'scoper.inc.php',
        );
    }

    private static function dumpStandardConfigFile(string $contents): void
    {
        FS::dumpFile('scoper.inc.php', $contents);
    }

    private function createConfigFromStandardFile(): Configuration
    {
        return $this->configFactory->create(
            $this->tmp.DIRECTORY_SEPARATOR.'scoper.inc.php',
        );
    }
}
