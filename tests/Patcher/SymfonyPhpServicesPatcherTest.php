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

use Closure;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversNothing]
final class SymfonyPhpServicesPatcherTest extends TestCase
{
    private const FILE_PATH = 'path/to/config.php';

    private Closure $patcher;

    protected function setUp(): void
    {
        $this->patcher = (require __DIR__.'/../../res/create-symfony-php-services-patcher.php')([self::FILE_PATH]);
    }

    #[DataProvider('symfonyConfigFileProvider')]
    public function test_it_can_patch_a_symfony_service_file(
        string $prefix,
        string $contents,
        string $expected,
    ): void {
        $actual = ($this->patcher)(self::FILE_PATH, $prefix, $contents);

        self::assertSame($expected, $actual);
    }

    public static function symfonyConfigFileProvider(): iterable
    {
        $prefix = 'Prefix';

        yield 'load statement' => [
            $prefix,
            <<<'PHP'
                use SomeNamespace\SomeClass;

                return static function (ContainerConfigurator $containerConfigurator) {
                    $services = $containerConfigurator->services();

                    $services->load('SomeNamespace\ConsoleColorDiff\\', __DIR__ . '/../src');

                    $services->set(SomeClass::class);
                }
                PHP,
            <<<'PHP'
                use SomeNamespace\SomeClass;

                return static function (ContainerConfigurator $containerConfigurator) {
                    $services = $containerConfigurator->services();

                    $services->load('Prefix\SomeNamespace\ConsoleColorDiff\\', __DIR__ . '/../src');

                    $services->set(SomeClass::class);
                }
                PHP,
        ];

        yield 'multiline load statement' => [
            $prefix,
            <<<'PHP'
                use SomeNamespace\SomeClass;

                return static function (ContainerConfigurator $containerConfigurator) {
                    $services = $containerConfigurator->services();

                    $services->load(
                        'SomeNamespace\ConsoleColorDiff\\',
                        __DIR__ . '/../src',
                    );

                    $services->set(SomeClass::class);
                }
                PHP,
            <<<'PHP'
                use SomeNamespace\SomeClass;

                return static function (ContainerConfigurator $containerConfigurator) {
                    $services = $containerConfigurator->services();

                    $services->load(
                        'Prefix\SomeNamespace\ConsoleColorDiff\\',
                        __DIR__ . '/../src',
                    );

                    $services->set(SomeClass::class);
                }
                PHP,
        ];

        yield 'double-quoted namespace' => [
            $prefix,
            <<<'PHP'
                $services->load("SomeNamespace\\ConsoleColorDiff\\", __DIR__ . '/../src');
                PHP,
            <<<'PHP'
                $services->load("Prefix\\SomeNamespace\\ConsoleColorDiff\\", __DIR__ . '/../src');
                PHP,
        ];

        yield 'double-quoted namespace with a prefix that contains an escape sequence' => [
            'Acme\nested',
            <<<'PHP'
                $services->load("SomeNamespace\\", __DIR__ . '/../src');
                PHP,
            <<<'PHP'
                $services->load("Acme\\nested\\SomeNamespace\\", __DIR__ . '/../src');
                PHP,
        ];

        yield 'named namespace argument' => [
            $prefix,
            <<<'PHP'
                $services->load(namespace: 'SomeNamespace\\', resource: __DIR__ . '/../src');
                PHP,
            <<<'PHP'
                $services->load(namespace: 'Prefix\SomeNamespace\\', resource: __DIR__ . '/../src');
                PHP,
        ];

        yield 'named namespace argument after the resource' => [
            $prefix,
            <<<'PHP'
                $services->load(
                    resource: __DIR__ . '/../src',
                    namespace: "SomeNamespace\\",
                );
                PHP,
            <<<'PHP'
                $services->load(
                    resource: __DIR__ . '/../src',
                    namespace: "Prefix\\SomeNamespace\\",
                );
                PHP,
        ];

        yield 'load statement followed by another named namespace argument' => [
            $prefix,
            <<<'PHP'
                $services->load('SomeNamespace\\', __DIR__ . '/../src')->tag('app.tag', ['namespace' => 'Other\\']);
                PHP,
            <<<'PHP'
                $services->load('Prefix\SomeNamespace\\', __DIR__ . '/../src')->tag('app.tag', ['namespace' => 'Other\\']);
                PHP,
        ];

        yield 'already prefixed namespace' => [
            $prefix,
            <<<'PHP'
                $services->load('Prefix\SomeNamespace\\', __DIR__ . '/../src');
                PHP,
            <<<'PHP'
                $services->load('Prefix\SomeNamespace\\', __DIR__ . '/../src');
                PHP,
        ];

        yield 'load statement without a namespace' => [
            $prefix,
            <<<'PHP'
                $loader->load(resource: __DIR__ . '/services.php');
                PHP,
            <<<'PHP'
                $loader->load(resource: __DIR__ . '/services.php');
                PHP,
        ];
    }
}
