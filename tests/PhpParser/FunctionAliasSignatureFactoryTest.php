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

namespace Humbug\PhpScoper\PhpParser;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use PhpParser\Node\Stmt\Function_;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use function sprintf;

/**
 * The signatures themselves are covered by the specs, see
 * specs/function-declaration/by-reference.php.
 *
 * @internal
 */
#[CoversClass(FunctionAliasSignatureFactory::class)]
final class FunctionAliasSignatureFactoryTest extends TestCase
{
    /**
     * @param list<array{string, string, array<string, mixed>}> $expectedLogRecords
     */
    #[DataProvider('provideFunctionDeclaration')]
    public function test_it_warns_when_a_default_value_cannot_be_copied(
        string $code,
        array $expectedLogRecords,
    ): void {
        $logger = new RecordingLogger();
        $factory = new FunctionAliasSignatureFactory(
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createWithPhpStormStubs(),
                SymbolsConfiguration::create(),
            ),
            $logger,
            'src/file.php',
        );

        $factory->create(self::parseFunction($code), 'foo');

        self::assertSame($expectedLogRecords, $logger->records);
    }

    public static function provideFunctionDeclaration(): iterable
    {
        yield 'default value that can be copied' => [
            <<<'PHP'
                <?php

                function foo($a = PHP_EOL, &$b = null) {}
                PHP,
            [],
        ];

        yield 'user constant default value' => [
            <<<'PHP'
                <?php

                function foo($a = FOO, &$b = null) {}
                PHP,
            [self::createWarning('a', 3)],
        ];

        yield 'class constant default value' => [
            <<<'PHP'
                <?php

                function foo($a = Bar::BAZ, &$b = null) {}
                PHP,
            [self::createWarning('a', 3)],
        ];

        yield 'magic constant default value on its own line' => [
            <<<'PHP'
                <?php

                function foo(
                    $a,
                    $b = __DIR__,
                    &$c = null,
                ) {}
                PHP,
            [self::createWarning('b', 5)],
        ];

        yield 'default value that cannot be copied after the last by-reference parameter' => [
            <<<'PHP'
                <?php

                function foo(&$a, $b = FOO) {}
                PHP,
            [],
        ];
    }

    /**
     * @return array{string, string, array<string, mixed>}
     */
    private static function createWarning(string $parameterName, int $line): array
    {
        return [
            LogLevel::WARNING,
            sprintf(
                'The alias of the function "foo" does not pass references on: the default value of the parameter $%s (src/file.php:%d) cannot be copied to it.',
                $parameterName,
                $line,
            ),
            [
                'file' => 'src/file.php',
                'line' => $line,
            ],
        ];
    }

    private static function parseFunction(string $code): Function_
    {
        $statements = (new Container())->getParser()->parse($code);
        $function = $statements[0] ?? null;

        self::assertInstanceOf(Function_::class, $function);

        return $function;
    }
}
