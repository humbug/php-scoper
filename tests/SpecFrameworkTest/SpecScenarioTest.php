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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\SpecFramework\SpecScenario;
use PhpParser\PhpVersion;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SpecScenario::class)]
#[Group('specs')]
final class SpecScenarioTest extends TestCase
{
    #[DataProvider('phpVersionProvider')]
    public function test_it_can_get_the_php_version_used(
        SpecScenario $scenario,
        ?PhpVersion $expected,
    ): void {
        $actual = $scenario->getPhpParserVersion();

        self::assertEquals($expected, $actual);
    }

    public static function phpVersionProvider(): iterable
    {
        yield 'no PHP version' => [
            self::createScenario(phpVersionUsed: null),
            null,
        ];

        yield 'specific PHP version' => [
            self::createScenario(80_200),
            PhpVersion::fromString('8.2'),
        ];
    }

    #[DataProvider('inputCodeProvider')]
    public function test_it_checks_that_the_input_is_php_code(
        string $inputCode,
        bool $allowNonPhpCode,
        bool $expectedToFail,
    ): void {
        $scenario = self::createScenario(
            inputCode: $inputCode,
            allowNonPhpCode: $allowNonPhpCode,
        );

        if ($expectedToFail) {
            $this->expectException(AssertionFailedError::class);
            $this->expectExceptionMessage('The input of the spec "[Meta title] Scenario title" has no PHP opening tag, so it is parsed as inline HTML.');
        }

        $scenario->checkInputIsPhpCode();

        $this->addToAssertionCount(1);
    }

    public static function inputCodeProvider(): iterable
    {
        yield 'PHP opening tag' => [
            '<?php echo "Hello";',
            false,
            false,
        ];

        yield 'short echo tag' => [
            '<?= "Hello" ?>',
            false,
            false,
        ];

        yield 'inline HTML before the PHP opening tag' => [
            "<p>Hello</p>\n<?php echo \"Hello\";",
            false,
            false,
        ];

        yield 'no PHP opening tag' => [
            'echo "Hello";',
            false,
            true,
        ];

        yield 'no PHP opening tag with non-PHP code allowed' => [
            'echo "Hello";',
            true,
            false,
        ];
    }

    private static function createScenario(
        ?int $phpVersionUsed = null,
        string $inputCode = '',
        bool $allowNonPhpCode = false,
    ): SpecScenario {
        return new SpecScenario(
            minPhpVersion: null,
            maxPhpVersion: null,
            phpVersionUsed: $phpVersionUsed,
            file: '',
            title: '[Meta title] Scenario title',
            inputCode: $inputCode,
            prefix: '',
            symbolsConfiguration: SymbolsConfiguration::create(),
            expectedCode: '',
            expectedRegisteredClasses: [],
            expectedRegisteredFunctions: [],
            expectedRecordedFunctionSignatures: [],
            allowNonPhpCode: $allowNonPhpCode,
        );
    }
}
