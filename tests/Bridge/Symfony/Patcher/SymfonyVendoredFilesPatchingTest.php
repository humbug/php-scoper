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

use Humbug\PhpScoper\Bridge\Symfony\SymfonyBridge;
use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;
use function count;
use function explode;
use function file_get_contents;
use function implode;
use function is_dir;
use function is_file;
use function sprintf;
use function str_replace;

/**
 * Runs the patchers on the files installed in the vendor directory of the
 * Symfony fixture sets, i.e. on the code of each supported Symfony version, and
 * compares the lines they change with the ones recorded in vendored-file-patches/.
 *
 * The fixture sets need their dependencies: the e2e_041, e2e_042 and e2e_043
 * targets install them and run this test for their Symfony version.
 *
 * @internal
 */
#[CoversClass(SymfonyClassNameLengthPatcher::class)]
#[CoversClass(SymfonyCodeTemplatePatcher::class)]
#[CoversClass(SymfonyFile::class)]
#[CoversClass(SymfonyRuntimePatcher::class)]
final class SymfonyVendoredFilesPatchingTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__.'/../../../../fixtures';
    private const PATCHES_DIR = __DIR__.'/vendored-file-patches';

    private const PREFIX = 'Humbug\Scoped';

    private const SYMFONY_6_4 = 'set041-symfony64';
    private const SYMFONY_7_4 = 'set042-symfony7';
    private const SYMFONY_8_2 = 'set043-symfony8';

    #[DataProvider('vendoredFileProvider')]
    public function test_it_patches_the_vendored_symfony_files(
        string $fixtureSet,
        string $file,
    ): void {
        $contents = self::readVendoredFile($fixtureSet, $file);
        $expectedPatch = self::readExpectedPatch($fixtureSet, $file);
        $logger = new RecordingLogger();

        $patchedContents = self::patch($file, $contents, $logger);

        self::assertSame($expectedPatch, self::describeChangedLines($contents, $patchedContents));
        self::assertSame([], array_column($logger->records, 1));
    }

    public static function vendoredFileProvider(): iterable
    {
        $filesOfEveryVersion = [
            'autoload_runtime.php',
            'symfony/cache/Adapter/PhpFilesAdapter.php',
            'symfony/dependency-injection/Compiler/ResolveInstanceofConditionalsPass.php',
            'symfony/dependency-injection/Dumper/PhpDumper.php',
            'symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php',
            'symfony/dependency-injection/Loader/FileLoader.php',
            'symfony/dependency-injection/Loader/PhpFileLoader.php',
            'symfony/error-handler/DebugClassLoader.php',
            'symfony/expression-language/Node/Node.php',
            'symfony/http-kernel/HttpKernelBrowser.php',
            'symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'symfony/runtime/GenericRuntime.php',
            'symfony/runtime/Internal/autoload_runtime.template',
            'symfony/security-bundle/DependencyInjection/MainConfiguration.php',
            'symfony/translation/Translator.php',
            'symfony/validator/Mapping/Loader/AbstractLoader.php',
            'symfony/var-exporter/ProxyHelper.php',
        ];

        $filesByVersion = [
            self::SYMFONY_6_4 => [
                ...$filesOfEveryVersion,
                'symfony/framework-bundle/Resources/config/validator.php',
            ],
            self::SYMFONY_7_4 => [
                ...$filesOfEveryVersion,
                'symfony/framework-bundle/DependencyInjection/Compiler/PhpConfigReferenceDumpPass.php',
                'symfony/framework-bundle/Resources/config/validator.php',
            ],
            self::SYMFONY_8_2 => [
                ...$filesOfEveryVersion,
                'symfony/dependency-injection/Compiler/PhpConfigReferenceDumpPass.php',
                'symfony/validator/Resources/config/validator.php',
            ],
        ];

        foreach ($filesByVersion as $fixtureSet => $files) {
            foreach ($files as $file) {
                yield $fixtureSet.': '.$file => [$fixtureSet, $file];
            }
        }
    }

    public static function getExpectedPatchPath(string $fixtureSet, string $file): string
    {
        return sprintf(
            '%s/%s/%s.patch',
            self::PATCHES_DIR,
            $fixtureSet,
            str_replace('/', '__', $file),
        );
    }

    public static function patch(string $file, string $contents, RecordingLogger $logger): string
    {
        $context = SymfonyPatcherContextFactory::create([], $logger);

        foreach ((new SymfonyBridge())->createPatchers() as $patcher) {
            $contents = $patcher('/path/to/project/vendor/'.$file, self::PREFIX, $contents, $context);
        }

        return $contents;
    }

    public static function describeChangedLines(string $original, string $patched): string
    {
        $originalLines = explode("\n", $original);
        $patchedLines = explode("\n", $patched);

        self::assertCount(count($originalLines), $patchedLines, 'The patchers must not add or remove lines.');

        $description = [];

        foreach ($originalLines as $index => $originalLine) {
            if ($patchedLines[$index] !== $originalLine) {
                $description[] = sprintf("@@ %d\n-%s\n+%s\n", $index + 1, $originalLine, $patchedLines[$index]);
            }
        }

        return implode('', $description);
    }

    public static function readVendoredFile(string $fixtureSet, string $file): string
    {
        $vendorDir = self::FIXTURES_DIR.'/'.$fixtureSet.'/vendor';

        if (!is_dir($vendorDir)) {
            self::markTestSkipped(
                sprintf(
                    'The dependencies of the fixture set are not installed. Run "make fixtures/%s/vendor".',
                    $fixtureSet,
                ),
            );
        }

        $path = $vendorDir.'/'.$file;

        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }

    private static function readExpectedPatch(string $fixtureSet, string $file): string
    {
        $path = self::getExpectedPatchPath($fixtureSet, $file);

        self::assertTrue(is_file($path), sprintf('The expected patch "%s" does not exist.', $path));

        return (string) file_get_contents($path);
    }
}
