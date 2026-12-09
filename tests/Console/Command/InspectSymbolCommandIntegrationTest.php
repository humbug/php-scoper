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

namespace Humbug\PhpScoper\Console\Command;

use Fidry\Console\Bridge\Application\SymfonyApplication;
use Fidry\Console\DisplayNormalizer;
use Humbug\PhpScoper\Console\Application;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\FileSystemTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Console\Tester\ApplicationTester;

/**
 * @internal
 */
#[CoversClass(InspectSymbolCommand::class)]
class InspectSymbolCommandIntegrationTest extends FileSystemTestCase
{
    private const STATIC_CONTENT = <<<'EOL'

        The usages of internal symbols (PHP native symbols or symbols configured via the `exclude-classes`, `exclude-functions` and `exclude-constants` settings) are left untouched.
        Exposed symbols (configured via the `expose-*` settings) are prefixed but aliased to their original symbol.
        Symbols that are neither internal nor exposed are prefixed and not aliased.
        The internal status does not take excluded namespaces (configured via the `exclude-namespaces` setting) into account; a symbol in an excluded namespace is reported as not exposed.

        For more information, see:
         * Symbols
         * Internal symbols
         * Excluded symbols
         * Exposed symbols


        EOL;

    private ApplicationTester $appTester;

    protected function setUp(): void
    {
        parent::setUp();

        $application = new Application(
            container: new Container(),
            version: 'TestVersion',
            releaseDate: '28/01/2020',
            isAutoExitEnabled: false,
            areExceptionsCaught: false,
        );

        $this->appTester = new ApplicationTester(
            new SymfonyApplication($application),
        );
    }

    public function test_inspects_the_given_symbol(): void
    {
        $input = [
            'inspect-symbol',
            'symbol' => 'Acme\Foo',
            'type' => SymbolType::CLASS_TYPE->value,
            '--no-interaction' => null,
            '--no-config' => null,
        ];

        $this->appTester->run($input);

        $expected = self::STATIC_CONTENT.<<<'EOL'
            No configuration loaded.

            Inspecting the symbol Acme\Foo for type class:

             * Internal: false
             * Exposed:  false


            EOL;

        $this->assertSameOutput($expected, 0);
    }

    public function test_inspects_the_given_symbol_for_any_type(): void
    {
        $input = [
            'inspect-symbol',
            'symbol' => 'Acme\Foo',
            '--no-interaction' => null,
            '--no-config' => null,
        ];

        $this->appTester->run($input);

        $expected = self::STATIC_CONTENT.<<<'EOL'
            No configuration loaded.

            Inspecting the symbol Acme\Foo for all types.

            As a class:
             * Internal: false
             * Exposed:  false

            As a function:
             * Internal: false
             * Exposed:  false

            As a constant:
             * Internal: false
             * Exposed:  false


            EOL;

        $this->assertSameOutput($expected, 0);
    }

    private function assertSameOutput(string $expectedOutput, int $expectedStatusCode): void
    {
        self::assertSame($expectedOutput, $this->getDisplay());
        self::assertSame($expectedStatusCode, $this->appTester->getStatusCode());
    }

    private function getDisplay(): string
    {
        return DisplayNormalizer::removeTrailingSpaces(
            $this->appTester->getDisplay(true),
        );
    }
}
