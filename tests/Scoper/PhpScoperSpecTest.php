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

namespace Humbug\PhpScoper\Scoper;

use ErrorException;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\PhpParser\Printer\FormatPreservingPrinter;
use Humbug\PhpScoper\PhpParser\Printer\Printer;
use Humbug\PhpScoper\PhpParser\Printer\StandardPrinter;
use Humbug\PhpScoper\PhpParser\Traverser\TraverserFactory;
use Humbug\PhpScoper\SpecFramework\SpecFinder;
use Humbug\PhpScoper\SpecFramework\SpecNormalizer;
use Humbug\PhpScoper\SpecFramework\SpecParser;
use Humbug\PhpScoper\SpecFramework\SpecScenario;
use Humbug\PhpScoper\SpecFramework\Throwable\UnparsableSpec;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PhpParser\Error as PhpParserError;
use PhpParser\PhpVersion;
use PhpParser\PrettyPrinter\Standard;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Throwable;
use UnexpectedValueException;
use function array_filter;
use function array_slice;
use function array_values;
use function explode;
use function implode;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;
use function str_starts_with;

/**
 * @internal
 */
#[Group('integration')]
#[Group('specs')]
#[CoversNothing]
class PhpScoperSpecTest extends TestCase
{
    /**
     * This test is to ensure no file is left in _specs for the CI. It is fine otherwise for this test to fail locally
     * when developing something.
     */
    public function test_it_uses_the_right_specs_directory(): void
    {
        $files = SpecFinder::findTmpSpecFiles();

        self::assertCount(0, $files);
    }

    #[DataProvider('provideValidFiles')]
    public function test_can_scope_valid_files(SpecScenario $scenario): void
    {
        $scenario->checkPHPVersionRequirements($scenario->phpVersionUsed);
        $scenario->checkInputIsPhpCode();

        $filePath = 'file.php';
        $symbolRecorder = new SymbolRecorder();

        $scoper = self::createScoper(
            $scenario->prefix,
            $scenario->symbolsConfiguration,
            $symbolRecorder,
            $scenario->getPhpParserVersion(),
            $scenario->preserveFormatting,
        );

        try {
            $actual = SpecNormalizer::trimTrailingSpaces(
                self::scopeWithoutPhpIssues($scoper, $filePath, $scenario->inputCode),
            );

            $scenario->failIfExpectedFailure($this);
        } catch (UnexpectedValueException $exception) {
            $scenario->assertExpectedFailure($this, $exception);

            return;
        } catch (PhpParserError $error) {
            self::handlePhpParserError($scenario, $error);
        } catch (Throwable $throwable) {
            throw UnparsableSpec::create($scenario->title, $throwable);
        }

        $scenario->assertExpectedResult(
            $this,
            $symbolRecorder,
            $actual,
        );
    }

    public static function provideValidFiles(): iterable
    {
        [$sourceDir, $files] = SpecFinder::findSpecFiles();

        foreach ($files as $file) {
            $scenarios = SpecParser::parseSpecFile($sourceDir, $file);

            foreach ($scenarios as $label => $scenario) {
                yield $label => [$scenario];
            }
        }
    }

    private static function scopeWithoutPhpIssues(
        Scoper $scoper,
        string $filePath,
        string $contents,
    ): string {
        set_error_handler(
            static function (int $severity, string $message, string $file, int $line): never {
                throw new ErrorException($message, 0, $severity, $file, $line);
            },
        );

        try {
            return $scoper->scope($filePath, $contents);
        } finally {
            restore_error_handler();
        }
    }

    private static function createScoper(
        string $prefix,
        SymbolsConfiguration $symbolsConfiguration,
        SymbolRecorder $symbolRecorder,
        ?PhpVersion $phpVersionUsed,
        bool $preserveFormatting,
    ): Scoper {
        $container = new Container();

        $reflector = InternalSymbolReflector::createWithPhpStormStubs()
            ->withAdditionalSymbols(
                $symbolsConfiguration->getExcludedClasses(),
                $symbolsConfiguration->getExcludedFunctions(),
                $symbolsConfiguration->getExcludedConstants(),
            );

        $symbolReflector = new ConfigurationSymbolReflector(
            $reflector,
            $symbolsConfiguration,
        );

        return new PhpScoper(
            $container->getParser($phpVersionUsed),
            new FakeScoper(),
            new TraverserFactory(
                $symbolReflector,
                $prefix,
                $symbolRecorder,
                cloneStatements: $preserveFormatting,
            ),
            self::createPrinter($phpVersionUsed, $preserveFormatting),
        );
    }

    private static function createPrinter(
        ?PhpVersion $phpVersionUsed,
        bool $preserveFormatting,
    ): Printer {
        $prettyPrinter = new Standard(
            null === $phpVersionUsed ? [] : ['phpVersion' => $phpVersionUsed],
        );

        return $preserveFormatting
            ? new FormatPreservingPrinter($prettyPrinter)
            : new StandardPrinter($prettyPrinter);
    }

    private static function handlePhpParserError(
        SpecScenario $scenario,
        PhpParserError $error,
    ): never {
        if (!str_starts_with($error->getMessage(), 'Syntax error,')) {
            throw UnparsableSpec::create($scenario->title, $error);
        }

        $lines = array_values(array_filter(explode("\n", $scenario->inputCode)));

        $startLineAttribute = $error->getAttributes()['startLine'];
        self::assertIsInt($startLineAttribute);
        $endLineAttribute = $error->getAttributes()['endLine'];
        self::assertIsInt($endLineAttribute);

        $startLine = $startLineAttribute - 1;
        $endLine = $endLineAttribute + 1;

        self::fail(
            sprintf(
                'Unexpected parse error found in the following lines: %s%s%s',
                $error->getMessage(),
                "\n\n> ",
                implode(
                    "\n> ",
                    array_slice($lines, $startLine, $endLine - $startLine + 1),
                ),
            ),
        );
    }
}
