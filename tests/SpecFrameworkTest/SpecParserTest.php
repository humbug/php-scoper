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

namespace Humbug\PhpScoper\SpecFrameworkTest;

use Humbug\PhpScoper\Configuration\RegexChecker;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Configuration\SymbolsConfigurationFactory;
use Humbug\PhpScoper\SpecFramework\SpecParser;
use Humbug\PhpScoper\SpecFramework\SpecScenario;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\SplFileInfo;
use function basename;
use function iterator_to_array;

/**
 * @internal
 */
#[CoversClass(SpecParser::class)]
#[Group('specs')]
final class SpecParserTest extends TestCase
{
    private const FIXTURE_DIR = __DIR__.'/Fixtures';

    #[DataProvider('specProvider')]
    public function test_it_can_parse_spec_files(
        string $path,
        array $expected,
    ): void {
        $actual = iterator_to_array(
            SpecParser::parseSpecFile(
                self::FIXTURE_DIR,
                self::createSpecSplFileInfo($path),
            ),
        );

        self::assertEquals($expected, $actual);
    }

    public static function specProvider(): iterable
    {
        $specCode = <<<'PHP'
            echo "Hello world!";

            PHP;

        $expectedCode = <<<'PHP'
            namespace Humbug;

            echo "Hello world!";

            PHP;

        yield 'simple spec' => [
            self::FIXTURE_DIR.'/simple-spec-file.php',
            [
                'Fixtures/simple-spec-file.php: 0' => new SpecScenario(
                    minPhpVersion: null,
                    maxPhpVersion: null,
                    phpVersionUsed: null,
                    file: 'Fixtures/simple-spec-file.php',
                    title: '[Example of simple spec file] spec #0',
                    inputCode: $specCode,
                    prefix: 'Humbug',
                    symbolsConfiguration: SymbolsConfiguration::create(
                        exposeGlobalConstants: false,
                        exposeGlobalFunctions: false,
                        exposeGlobalClasses: false,
                    ),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: [],
                    expectedRegisteredFunctions: [],
                    expectedRecordedFunctionSignatures: [],
                ),
                'Fixtures/simple-spec-file.php: A spec with a title' => new SpecScenario(
                    minPhpVersion: null,
                    maxPhpVersion: null,
                    phpVersionUsed: null,
                    file: 'Fixtures/simple-spec-file.php:33',
                    title: '[Example of simple spec file] A spec with a title',
                    inputCode: $specCode,
                    prefix: 'Humbug',
                    symbolsConfiguration: SymbolsConfiguration::create(
                        exposeGlobalConstants: false,
                        exposeGlobalFunctions: false,
                        exposeGlobalClasses: false,
                    ),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: [],
                    expectedRegisteredFunctions: [],
                    expectedRecordedFunctionSignatures: [],
                ),
                'Fixtures/simple-spec-file.php: A spec with regex characters in its title: a/b (c) [d] e.f?' => new SpecScenario(
                    minPhpVersion: null,
                    maxPhpVersion: null,
                    phpVersionUsed: null,
                    file: 'Fixtures/simple-spec-file.php:43',
                    title: '[Example of simple spec file] A spec with regex characters in its title: a/b (c) [d] e.f?',
                    inputCode: $specCode,
                    prefix: 'Humbug',
                    symbolsConfiguration: SymbolsConfiguration::create(
                        exposeGlobalConstants: false,
                        exposeGlobalFunctions: false,
                        exposeGlobalClasses: false,
                    ),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: [],
                    expectedRegisteredFunctions: [],
                    expectedRecordedFunctionSignatures: [],
                ),
            ],
        ];

        yield 'complete spec' => [
            self::FIXTURE_DIR.'/complete-spec-file.php',
            [
                'Fixtures/complete-spec-file.php: Spec with default meta values' => new SpecScenario(
                    minPhpVersion: 70_200,
                    maxPhpVersion: 80_300,
                    phpVersionUsed: 70_400,
                    file: 'Fixtures/complete-spec-file.php:42',
                    title: '[Example of simple spec file] Spec with default meta values',
                    inputCode: $specCode,
                    prefix: 'Humbug',
                    symbolsConfiguration: self::createSymbolsConfiguration([
                        'expose-global-constants' => true,
                        'expose-global-classes' => true,
                        'expose-global-functions' => true,
                        'expose-namespaces' => ['ExposedNamespace'],
                        'expose-constants' => ['EXPOSED_CONST'],
                        'expose-classes' => ['ExposedClass'],
                        'expose-functions' => ['exposed_function'],
                        'exclude-namespaces' => ['ExcludedNamespace'],
                        'exclude-constants' => ['EXCLUDED_CONST'],
                        'exclude-classes' => ['ExcludedClass'],
                        'exclude-functions' => ['excluded_function'],
                    ]),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: ['Acme\RecordedClass', 'Humbug\Acme\RecordedClass'],
                    expectedRegisteredFunctions: ['Acme\recorded_function', 'Humbug\Acme\recorded_function'],
                    expectedRecordedFunctionSignatures: [],
                    preserveFormatting: false,
                    allowNonPhpCode: true,
                ),
                'Fixtures/complete-spec-file.php: Spec with the more verbose form' => new SpecScenario(
                    minPhpVersion: 70_200,
                    maxPhpVersion: 80_300,
                    phpVersionUsed: 70_400,
                    file: 'Fixtures/complete-spec-file.php:52',
                    title: '[Example of simple spec file] Spec with the more verbose form',
                    inputCode: $specCode,
                    prefix: 'Humbug',
                    symbolsConfiguration: self::createSymbolsConfiguration([
                        'expose-global-constants' => true,
                        'expose-global-classes' => true,
                        'expose-global-functions' => true,
                        'expose-namespaces' => ['ExposedNamespace'],
                        'expose-constants' => ['EXPOSED_CONST'],
                        'expose-classes' => ['ExposedClass'],
                        'expose-functions' => ['exposed_function'],
                        'exclude-namespaces' => ['ExcludedNamespace'],
                        'exclude-constants' => ['EXCLUDED_CONST'],
                        'exclude-classes' => ['ExcludedClass'],
                        'exclude-functions' => ['excluded_function'],
                    ]),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: ['Acme\RecordedClass', 'Humbug\Acme\RecordedClass'],
                    expectedRegisteredFunctions: ['Acme\recorded_function', 'Humbug\Acme\recorded_function'],
                    expectedRecordedFunctionSignatures: [],
                    preserveFormatting: false,
                    allowNonPhpCode: true,
                ),
                'Fixtures/complete-spec-file.php: Spec with overridden meta values' => new SpecScenario(
                    minPhpVersion: 70_300,
                    maxPhpVersion: 80_200,
                    phpVersionUsed: 80_300,
                    file: 'Fixtures/complete-spec-file.php:64',
                    title: '[Example of simple spec file] Spec with overridden meta values',
                    inputCode: $specCode,
                    prefix: 'AnotherPrefix',
                    symbolsConfiguration: self::createSymbolsConfiguration([
                        'expose-global-constants' => false,
                        'expose-global-classes' => false,
                        'expose-global-functions' => false,
                        'expose-namespaces' => ['AnotherExposedNamespace'],
                        'expose-constants' => ['ANOTHER_EXPOSED_CONST'],
                        'expose-classes' => ['AnotherExposedClass'],
                        'expose-functions' => ['another_exposed_function'],
                        'exclude-namespaces' => ['AnotherExcludedNamespace'],
                        'exclude-constants' => ['ANOTHER_EXCLUDED_CONST'],
                        'exclude-classes' => ['AnotherExcludedClass'],
                        'exclude-functions' => ['another_excluded_function'],
                    ]),
                    expectedCode: $expectedCode,
                    expectedRegisteredClasses: ['AnotherRecordedClass'],
                    expectedRegisteredFunctions: ['AnotherRecordedFunction'],
                    expectedRecordedFunctionSignatures: [],
                    preserveFormatting: true,
                    allowNonPhpCode: false,
                ),
            ],
        ];
    }

    private static function createSpecSplFileInfo(string $path): SplFileInfo
    {
        return new SplFileInfo(
            $path,
            Path::makeRelative($path, self::FIXTURE_DIR),
            basename($path),
        );
    }

    private static function createSymbolsConfiguration(array $config): SymbolsConfiguration
    {
        static $factory;

        $factory ??= new SymbolsConfigurationFactory(new RegexChecker());

        return $factory->createSymbolsConfiguration($config);
    }
}
