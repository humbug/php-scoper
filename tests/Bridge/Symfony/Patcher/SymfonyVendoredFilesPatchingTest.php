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
use Humbug\PhpScoper\Patcher\ScopingContextFactory;
use Humbug\PhpScoper\PhpParser\Parser\StandardParserFactory;
use Humbug\PhpScoper\RecordingLogger;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;
use function implode;
use function is_dir;
use function Safe\file_get_contents;
use function Safe\preg_replace;
use function sprintf;

/**
 * Runs the patchers on the files installed in the vendor directory of the
 * Symfony fixture sets, i.e. on the code of each supported Symfony version.
 *
 * The fixture sets need their dependencies: the e2e_041, e2e_042 and e2e_043
 * targets install them and run this test for their Symfony version.
 *
 * @internal
 */
#[CoversClass(SymfonyCodeTemplatePatcher::class)]
#[CoversClass(SymfonySerializedDefinitionPatcher::class)]
final class SymfonyVendoredFilesPatchingTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__.'/../../../../fixtures';

    private const PREFIXES = ['Humbug\Scoped', 'vendor_prefix'];

    private const SYMFONY_6_4 = 'set041-symfony64';
    private const SYMFONY_7_4 = 'set042-symfony7';
    private const SYMFONY_8_2 = 'set043-symfony8';

    #[DataProvider('vendoredFileProvider')]
    public function test_it_patches_the_vendored_symfony_files(
        string $fixtureSet,
        string $file,
        string $prefix,
    ): void {
        $contents = self::readVendoredFile($fixtureSet, $file);
        $logger = new RecordingLogger();
        $context = ScopingContextFactory::create(logger: $logger);

        $patchedContents = $contents;

        foreach ((new SymfonyBridge())->createPatchers() as $patcher) {
            $patchedContents = $patcher('/path/to/project/vendor/'.$file, $prefix, $patchedContents, $context);
        }

        self::assertNotSame($contents, $patchedContents);
        self::assertSame([], array_column($logger->records, 1));
        self::assertSame(
            self::findControlCharacters($contents),
            self::findControlCharacters($patchedContents),
        );
    }

    public static function vendoredFileProvider(): iterable
    {
        $filesOfEveryVersion = [
            'symfony/dependency-injection/Dumper/PhpDumper.php',
            'symfony/dependency-injection/Loader/Configurator/Traits/ParentTrait.php',
            'symfony/var-exporter/ProxyHelper.php',
        ];

        $filesWithSerializedDefinitions = [
            'symfony/dependency-injection/Compiler/ResolveInstanceofConditionalsPass.php',
            'symfony/dependency-injection/Loader/FileLoader.php',
        ];

        $filesByVersion = [
            self::SYMFONY_6_4 => [...$filesOfEveryVersion, ...$filesWithSerializedDefinitions],
            self::SYMFONY_7_4 => [...$filesOfEveryVersion, ...$filesWithSerializedDefinitions],
            self::SYMFONY_8_2 => $filesOfEveryVersion,
        ];

        foreach ($filesByVersion as $fixtureSet => $files) {
            foreach ($files as $file) {
                foreach (self::PREFIXES as $prefix) {
                    yield $fixtureSet.': '.$file.' with the prefix '.$prefix => [$fixtureSet, $file, $prefix];
                }
            }
        }
    }

    /**
     * @return string the control characters, other than the line breaks, of the evaluated strings
     */
    private static function findControlCharacters(string $contents): string
    {
        $statements = (new StandardParserFactory())->createParser()->parse($contents);

        self::assertNotEmpty($statements);

        $nodeFinder = new NodeFinder();
        $strings = [
            ...$nodeFinder->findInstanceOf($statements, String_::class),
            ...$nodeFinder->findInstanceOf($statements, InterpolatedStringPart::class),
        ];

        return preg_replace('/[\P{Cc}\n]++/u', '', implode('', array_column($strings, 'value')));
    }

    private static function readVendoredFile(string $fixtureSet, string $file): string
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

        return file_get_contents($path);
    }
}
