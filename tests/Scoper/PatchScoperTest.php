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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\Patcher;
use Humbug\PhpScoper\Patcher\ScopingContext;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use PhpParser\PhpVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use Psr\Log\NullLogger;
use function sprintf;

/**
 * @internal
 */
#[CoversClass(PatchScoper::class)]
class PatchScoperTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @var ObjectProphecy<Scoper>
     */
    private ObjectProphecy $decoratedScoperProphecy;

    private Scoper $decoratedScoper;

    protected function setUp(): void
    {
        $this->decoratedScoperProphecy = $this->prophesize(Scoper::class);
        $this->decoratedScoper = $this->decoratedScoperProphecy->reveal();
    }

    public function test_applies_the_list_of_patches_to_the_scoped_file(): void
    {
        $filePath = '/path/to/file.php';
        $contents = 'Original file content';
        $prefix = 'Humbug';
        $context = self::createContext();
        $patcher = new class implements Patcher {
            public ?ScopingContext $context = null;

            public function __invoke(string $filePath, string $prefix, string $contents, ?ScopingContext $context = null): string
            {
                $this->context = $context;

                return sprintf('patchedContent<%s,%s,%s>', $filePath, $prefix, $contents);
            }
        };

        $this->decoratedScoperProphecy
            ->scope($filePath, $contents)
            ->willReturn('Decorated scoper contents');

        $expected = 'patchedContent</path/to/file.php,Humbug,Decorated scoper contents>';

        $scoper = new PatchScoper(
            $this->decoratedScoper,
            $prefix,
            $patcher,
            $context,
        );

        $actual = $scoper->scope($filePath, $contents);

        self::assertSame($expected, $actual);
        self::assertSame($context, $patcher->context);

        $this->decoratedScoperProphecy->scope(Argument::cetera())->shouldHaveBeenCalledTimes(1);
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
