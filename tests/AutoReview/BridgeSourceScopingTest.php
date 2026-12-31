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

namespace Humbug\PhpScoper\AutoReview;

use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PhpToken;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use function array_filter;
use function array_map;
use function array_values;
use function in_array;
use function Safe\file_get_contents;
use const T_CONSTANT_ENCAPSED_STRING;
use const T_ENCAPSED_AND_WHITESPACE;

/**
 * The PHAR of PHP-Scoper is built by scoping PHP-Scoper itself. The bridges
 * write the names of the frameworks they patch in strings, which must stay
 * unchanged when PHP-Scoper is scoped.
 *
 * @internal
 */
#[CoversNothing]
#[Group('integration')]
final class BridgeSourceScopingTest extends TestCase
{
    private const ROOT_DIR = __DIR__.'/../..';

    private static Scoper $scoper;

    public static function setUpBeforeClass(): void
    {
        $container = new Container();

        self::$scoper = $container->getScoperFactory()->createScoper(
            $container->getConfigurationFactory()->create(self::ROOT_DIR.'/scoper.inc.php'),
            new SymbolRecorder(),
        );
    }

    #[DataProvider('bridgeFileProvider')]
    public function test_the_strings_of_the_bridges_are_unchanged_when_php_scoper_is_scoped(string $filePath): void
    {
        $contents = file_get_contents($filePath);

        $scopedContents = self::$scoper->scope($filePath, $contents);

        self::assertSame(
            self::collectStrings($contents),
            self::collectStrings($scopedContents),
        );
    }

    public static function bridgeFileProvider(): iterable
    {
        $files = Finder::create()
            ->files()
            ->in(self::ROOT_DIR.'/src/Bridge')
            ->name('*.php')
            ->sortByName();

        foreach ($files as $file) {
            yield $file->getRelativePathname() => [$file->getRealPath()];
        }
    }

    public function test_it_detects_a_changed_string(): void
    {
        $contents = <<<'PHP'
            <?php

            namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

            const DEFINITION_CLASS = 'Symfony\Component\DependencyInjection\Definition';

            PHP;

        $scopedContents = self::$scoper->scope(self::ROOT_DIR.'/src/Bridge/Example.php', $contents);

        self::assertNotSame(
            self::collectStrings($contents),
            self::collectStrings($scopedContents),
        );
    }

    /**
     * @return list<string>
     */
    private static function collectStrings(string $contents): array
    {
        return array_values(
            array_map(
                static fn (PhpToken $token): string => $token->text,
                array_filter(
                    PhpToken::tokenize($contents),
                    static fn (PhpToken $token): bool => in_array(
                        $token->id,
                        [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE],
                        true,
                    ),
                ),
            ),
        );
    }
}
