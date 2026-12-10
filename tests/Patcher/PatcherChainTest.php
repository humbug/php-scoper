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

namespace Humbug\PhpScoper\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use PhpParser\PhpVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use function implode;
use function sprintf;
use function str_replace;

/**
 * @internal
 */
#[CoversClass(PatcherChain::class)]
class PatcherChainTest extends TestCase
{
    public function test_it_applies_all_the_inner_patchers(): void
    {
        $filePath = '/path/to/file.php';
        $contents = 'OriginalContent';
        $prefix = 'Humbug';
        $patchers = [
            self::createPatcher(0),
            self::createPatcher(1),
            self::createPatcher(2),
        ];

        $patcher = new PatcherChain($patchers);

        $expected = <<<'EOF'
            patcher#2{
                /path/to/file.php,
                Humbug,
                patcher#1{
                    /path/to/file.php,
                    Humbug,
                    patcher#0{
                        /path/to/file.php,
                        Humbug,
                        OriginalContent
                    }
                }
            }
            EOF;

        // The line returns are purely for readability
        $expected = str_replace([' ', "\n"], ['', ''], $expected);

        $actual = $patcher($filePath, $prefix, $contents);

        self::assertSame($expected, $actual);
    }

    public function test_it_passes_the_scoping_context_to_all_the_inner_patchers(): void
    {
        $context = self::createContext();
        $receivedContexts = [];
        $createPatcher = static function (int $id) use (&$receivedContexts): callable {
            return static function (string $filePath, string $prefix, string $contents, ScopingContext $context) use ($id, &$receivedContexts): string {
                $receivedContexts[$id] = $context;

                return $contents;
            };
        };

        $patcher = new PatcherChain([
            $createPatcher(0),
            $createPatcher(1),
        ]);

        $patcher('/path/to/file.php', 'Humbug', 'OriginalContent', $context);

        self::assertSame([0 => $context, 1 => $context], $receivedContexts);
    }

    public function test_it_exposes_its_inner_patchers(): void
    {
        $patchers = [
            self::createPatcher(0),
            self::createPatcher(1),
            self::createPatcher(2),
        ];

        $patcher = new PatcherChain($patchers);

        self::assertSame($patchers, $patcher->getPatchers());
    }

    private static function createPatcher(int $id): callable
    {
        return static fn (string $filePath, string $prefix, string $contents) => sprintf(
            'patcher#%s{%s}',
            $id,
            implode(',', [$filePath, $prefix, $contents]),
        );
    }

    private static function createContext(): ScopingContext
    {
        $symbolsConfiguration = SymbolsConfiguration::create();

        return new ScopingContext(
            PhpVersion::getHostVersion(),
            false,
            $symbolsConfiguration,
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                $symbolsConfiguration,
            ),
            new NullLogger(),
        );
    }
}
