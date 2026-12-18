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

namespace Humbug\PhpScoper\Bridge\Laravel\Scoper;

use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeLexer;
use Humbug\PhpScoper\Bridge\Laravel\Blade\BladePhpPrefixer;
use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeSymbolPrefixer;
use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeTemplatePrefixer;
use Humbug\PhpScoper\Bridge\Laravel\Blade\BladeUseDirectivePrefixer;
use Humbug\PhpScoper\Bridge\Laravel\LaravelBridge;
use Humbug\PhpScoper\Configuration\Configuration;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\Patcher\PatcherChain;
use Humbug\PhpScoper\Scoper\Factory\StandardScoperFactory;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;
use function array_map;
use function is_dir;
use function json_decode;
use function json_encode;
use function sprintf;
use function str_replace;
use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

/**
 * Scopes the Blade templates installed in the vendor directory of the Laravel
 * fixture sets, i.e. the templates of each supported Laravel version, and
 * compiles them with the Blade compiler of that version.
 *
 * @internal
 */
#[CoversClass(BladeScoper::class)]
#[CoversClass(BladeLexer::class)]
#[CoversClass(BladePhpPrefixer::class)]
#[CoversClass(BladeSymbolPrefixer::class)]
#[CoversClass(BladeTemplatePrefixer::class)]
#[CoversClass(BladeUseDirectivePrefixer::class)]
final class LaravelVendoredTemplatesScopingTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__.'/../../../../fixtures';

    private const PREFIX = 'Humbug';

    /**
     * @param array<string, string> $expectedScopedExcerpts Excerpt of a scoped template by path relative to the framework
     */
    #[DataProvider('fixtureSetProvider')]
    public function test_it_only_adds_the_prefix_to_the_templates_of_the_framework(
        string $fixtureSet,
        int $expectedTemplateCount,
        array $expectedScopedExcerpts,
    ): void {
        $templates = self::findVendoredTemplates($fixtureSet);
        $scoper = self::createScoper();

        $scopedTemplates = [];
        $unprefixedTemplates = [];

        foreach ($templates as $path => $template) {
            $scopedTemplates[$path] = $scoper->scope($path, $template);
            $unprefixedTemplates[$path] = self::removePrefix($scopedTemplates[$path]);
        }

        self::assertCount($expectedTemplateCount, $templates);
        self::assertSame($templates, $unprefixedTemplates);

        foreach ($expectedScopedExcerpts as $path => $expectedScopedExcerpt) {
            self::assertStringContainsString(
                $expectedScopedExcerpt,
                $scopedTemplates[self::FIXTURES_DIR.'/'.$fixtureSet.'/vendor/laravel/framework/src/Illuminate/'.$path],
            );
        }
    }

    public static function fixtureSetProvider(): iterable
    {
        $expectedScopedExcerpts = [
            'Mail/resources/views/html/panel.blade.php' => <<<'BLADE'
                {{ Humbug\Illuminate\Mail\Markdown::parse($slot) }}
                BLADE,
            'Notifications/resources/views/email.blade.php' => <<<'BLADE'
                <?php
                    $color = match ($level) {
                BLADE,
            'Foundation/resources/exceptions/renderer/components/vendor-frames.blade.php' => <<<'BLADE'
                @use('Humbug\Illuminate\Support\Str')
                BLADE,
        ];

        yield 'Laravel 12' => [
            'fixtureSet' => 'set027-laravel',
            'expectedTemplateCount' => 77,
            'expectedScopedExcerpts' => $expectedScopedExcerpts,
        ];

        yield 'Laravel 13' => [
            'fixtureSet' => 'set046-laravel13',
            'expectedTemplateCount' => 78,
            'expectedScopedExcerpts' => $expectedScopedExcerpts,
        ];
    }

    #[DataProvider('compiledFixtureSetProvider')]
    public function test_the_blade_compiler_compiles_the_scoped_templates_like_the_original_ones(
        string $fixtureSet,
        int $expectedTemplateCount,
    ): void {
        $templates = self::findVendoredTemplates($fixtureSet);
        $scoper = self::createScoper();

        $scopedTemplates = [];

        foreach ($templates as $path => $template) {
            $scopedTemplates[$path] = $scoper->scope($path, $template);
        }

        $compiledTemplates = self::compile($fixtureSet, $templates);
        $compiledScopedTemplates = self::compile($fixtureSet, $scopedTemplates);

        self::assertCount($expectedTemplateCount, $compiledTemplates);
        self::assertSame(
            $compiledTemplates,
            array_map(self::removePrefix(...), $compiledScopedTemplates),
        );
    }

    public static function compiledFixtureSetProvider(): iterable
    {
        yield 'Laravel 12' => [
            'fixtureSet' => 'set027-laravel',
            'expectedTemplateCount' => 77,
        ];

        yield 'Laravel 13' => [
            'fixtureSet' => 'set046-laravel13',
            'expectedTemplateCount' => 78,
        ];
    }

    /**
     * @return array<string, string> Contents by path
     */
    private static function findVendoredTemplates(string $fixtureSet): array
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

        $templates = [];

        foreach (Finder::create()->files()->in($vendorDir.'/laravel/framework')->name('*.blade.php')->sortByName() as $file) {
            $templates[$file->getPathname()] = $file->getContents();
        }

        return $templates;
    }

    private static function createScoper(): Scoper
    {
        $container = new Container();
        $bridge = new LaravelBridge();

        $scoperFactory = new StandardScoperFactory(
            $container->getConfigurationSymbolReflectorFactory(),
            $container->getParserFactory(),
            $container->getPrinterFactory(),
            $bridge,
        );

        return $scoperFactory->createScoper(
            new Configuration(
                path: null,
                outputDir: null,
                prefix: self::PREFIX,
                phpVersion: null,
                filesWithContents: [],
                excludedFilesWithContents: [],
                patcher: new PatcherChain($bridge->createPatchers()),
                symbolsConfiguration: SymbolsConfiguration::create(),
            ),
            new SymbolRecorder(),
        );
    }

    private static function removePrefix(string $contents): string
    {
        return str_replace(
            [self::PREFIX.'\\\\', self::PREFIX.'\\'],
            '',
            $contents,
        );
    }

    /**
     * Compiles the templates with the Blade compiler of the fixture set, in
     * another process since its classes have the names of the ones PHP-Scoper
     * depends on.
     *
     * @param array<string, string> $templates
     *
     * @return array<string> Compiled templates by path
     */
    private static function compile(string $fixtureSet, array $templates): array
    {
        $process = new Process([
            PHP_BINARY,
            __DIR__.'/compile-blade-templates.php',
            self::FIXTURES_DIR.'/'.$fixtureSet.'/vendor/autoload.php',
        ]);
        $process->setInput(json_encode($templates, JSON_THROW_ON_ERROR));
        $process->mustRun();

        $compiledTemplates = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($compiledTemplates);
        self::assertContainsOnlyString($compiledTemplates);

        return $compiledTemplates;
    }
}
