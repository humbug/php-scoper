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

namespace Humbug\PhpScoper\Bridge\Laravel\Patcher;

use Humbug\PhpScoper\Bridge\Laravel\LaravelBridge;
use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\Configuration\Configuration;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\Patcher\PatcherChain;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Scoper\Factory\StandardScoperFactory;
use Humbug\PhpScoper\Symbol\SymbolRecorder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;
use function file_get_contents;
use function is_dir;
use function sprintf;

/**
 * Scopes the files installed in the vendor directory of the Laravel fixture
 * sets, i.e. the code of each supported Laravel version, with the patchers of
 * the bridge.
 *
 * @internal
 */
#[CoversClass(LaravelClassAliasPatcher::class)]
#[CoversClass(LaravelConsoleComponentPatcher::class)]
#[CoversClass(LaravelDatabaseNamespacePatcher::class)]
#[CoversClass(LaravelDirectory::class)]
#[CoversClass(LaravelDynamicComponentPatcher::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(LaravelGeneratedCodePatcher::class)]
#[CoversClass(LaravelOncePatcher::class)]
#[CoversClass(LaravelProviderPartitionPatcher::class)]
#[CoversClass(LaravelQueuedJobHandlerPatcher::class)]
#[CoversClass(LaravelRealTimeFacadePatcher::class)]
#[CoversClass(LaravelSerializedClosurePatcher::class)]
#[CoversClass(NameInString::class)]
#[CoversClass(PhpStringLiterals::class)]
#[CoversClass(QuotedName::class)]
final class LaravelVendoredFilesPatchingTest extends TestCase
{
    private const FIXTURES_DIR = __DIR__.'/../../../../fixtures';

    private const LARAVEL_12 = 'set027-laravel';
    private const LARAVEL_13 = 'set046-laravel13';

    /**
     * @param list<string> $expectedPatchedLines
     */
    #[DataProvider('frameworkFileProvider')]
    public function test_it_patches_the_scoped_file_of_the_framework(
        string $fixtureSet,
        string $file,
        array $expectedPatchedLines,
    ): void {
        $filePath = self::FIXTURES_DIR.'/'.$fixtureSet.'/vendor/laravel/framework/src/Illuminate/'.$file;
        $contents = self::readVendoredFile($fixtureSet, $filePath);
        $logger = new RecordingLogger();

        $scopedContents = self::scope($filePath, $contents, $logger);

        foreach ($expectedPatchedLines as $expectedPatchedLine) {
            self::assertStringContainsString($expectedPatchedLine."\n", $scopedContents);
        }
        self::assertSame([], array_column($logger->records, 1));
    }

    public static function frameworkFileProvider(): iterable
    {
        $files = [
            'Console/View/Components/Factory.php' => [
                <<<'PHP'
                            $component = '\\Humbug\\Illuminate\\Console\\View\\Components\\'.ucfirst($method);
                    PHP,
            ],
            'Database/Eloquent/Factories/Factory.php' => [
                <<<'PHP'
                        public static $namespace = 'Humbug\\Database\\Factories\\';
                    PHP,
                <<<'PHP'
                                return 'Humbug\\App\\';
                    PHP,
                <<<'PHP'
                            static::$namespace = 'Humbug\\Database\\Factories\\';
                    PHP,
            ],
            'Foundation/AliasLoader.php' => [
                <<<'PHP'
                        protected static $facadeNamespace = 'Humbug\\Facades\\';
                    PHP,
                <<<'PHP'
                            $unprefixedAlias = \substr($alias, 7);

                            if (! isset($this->aliases[$alias]) && \str_starts_with($alias, 'Humbug\\') && isset($this->aliases[$unprefixedAlias])) {
                                return \class_alias($this->aliases[$unprefixedAlias], $alias);
                            }

                            if (isset($this->aliases[$alias])) {
                    PHP,
                <<<'PHP'
                                (static fn (string $unprefixedTarget): string => \class_exists('Humbug\\'.$unprefixedTarget) || \interface_exists('Humbug\\'.$unprefixedTarget) ? 'Humbug\\'.$unprefixedTarget : $unprefixedTarget)(substr($alias, strlen(static::$facadeNamespace))),
                    PHP,
            ],
            'Foundation/stubs/facade.stub' => [
                <<<'PHP'
                    namespace DummyNamespace;

                    use Humbug\Illuminate\Support\Facades\Facade;
                    PHP,
            ],
            'Routing/Route.php' => [
                <<<'PHP'
                                    'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                                    'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                    PHP,
            ],
            'Routing/RouteAction.php' => [
                <<<'PHP'
                                'O:54:"Humbug\\Laravel\\SerializableClosure\\SerializableClosure',
                                'O:62:"Humbug\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
                    PHP,
            ],
            'Foundation/Application.php' => [
                <<<'PHP'
                                ->partition(fn ($provider) => str_starts_with($provider, 'Humbug\\Illuminate\\'));
                    PHP,
            ],
            'Queue/Queue.php' => [
                <<<'PHP'
                                'job' => 'Humbug\\Illuminate\\Queue\\CallQueuedHandler@call',
                    PHP,
            ],
            'Support/helpers.php' => [
                <<<'PHP'
                            $onceable = Onceable::tryFromTrace(
                                (static fn (array $trace): array => 'once' === ($trace[1]['function'] ?? null) && !isset($trace[1]['class']) ? \array_slice($trace, 1) : \array_slice($trace, 0, 2))(\debug_backtrace(\DEBUG_BACKTRACE_PROVIDE_OBJECT, 3)),
                                $callback,
                            );
                    PHP,
            ],
            'View/Compilers/BladeCompiler.php' => [
                <<<'PHP'
                                    ? "<?php if (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}', {$expression})): ?>"
                    PHP,
                <<<'PHP'
                                    : "<?php if (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";
                    PHP,
                <<<'PHP'
                                    ? "<?php if (! \Humbug\Illuminate\Support\Facades\Blade::check('{$name}', {$expression})): ?>"
                    PHP,
                <<<'PHP'
                                    : "<?php if (! \Humbug\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";
                    PHP,
                <<<'PHP'
                                    ? "<?php elseif (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}', {$expression})): ?>"
                    PHP,
                <<<'PHP'
                                    : "<?php elseif (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";
                    PHP,
            ],
            'View/Compilers/ComponentTagCompiler.php' => [
                <<<'PHP'
                                    ? "\$__env->getContainer()->make(\\Humbug\\Illuminate\\View\\Factory::class)->make('{$component}')"
                    PHP,
                <<<'PHP'
                    <?php if (isset($attributes) && $attributes instanceof \Humbug\Illuminate\View\ComponentAttributeBag): ?>
                    PHP,
                <<<'PHP'
                                        return ":class=\"\Humbug\Illuminate\Support\Arr::toCssClasses{$match[2]}\"";
                    PHP,
                <<<'PHP'
                                        return ":style=\"\Humbug\Illuminate\Support\Arr::toCssStyles{$match[2]}\"";
                    PHP,
                <<<'PHP'
                                        ? "'{$attribute}' => \Humbug\Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute({$value})"
                    PHP,
            ],
            'View/Compilers/Concerns/CompilesAuthorizations.php' => [
                <<<'PHP'
                            return "<?php if (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->check{$expression}): ?>";
                    PHP,
                <<<'PHP'
                            return "<?php if (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->denies{$expression}): ?>";
                    PHP,
                <<<'PHP'
                            return "<?php if (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->any{$expression}): ?>";
                    PHP,
                <<<'PHP'
                            return "<?php elseif (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->check{$expression}): ?>";
                    PHP,
                <<<'PHP'
                            return "<?php elseif (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->denies{$expression}): ?>";
                    PHP,
                <<<'PHP'
                            return "<?php elseif (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->any{$expression}): ?>";
                    PHP,
            ],
            'View/Compilers/Concerns/CompilesClasses.php' => [
                <<<'PHP'
                            return "class=\"<?php echo \Humbug\Illuminate\Support\Arr::toCssClasses{$expression}; ?>\"";
                    PHP,
            ],
            'View/Compilers/Concerns/CompilesComponents.php' => [
                <<<'PHP'
                                '<?php $component = '.$component.'::resolve('.($data ?: '[]').' + (isset($attributes) && $attributes instanceof \Humbug\Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>',
                    PHP,
                <<<'PHP'
                            return "<?php \$attributes ??= new \\Humbug\\Illuminate\\View\\ComponentAttributeBag;
                    PHP,
                <<<'PHP'
                    \$__propNames = \Humbug\Illuminate\View\ComponentAttributeBag::extractPropNames({$expression});
                    PHP,
                <<<'PHP'
                    \$attributes = new \Humbug\Illuminate\View\ComponentAttributeBag(\$__newAttributes);
                    PHP,
            ],
            'View/Compilers/Concerns/CompilesLayouts.php' => [
                <<<'PHP'
                            return "<?php echo \Humbug\Illuminate\View\Factory::parentPlaceholder('{$escapedLastSection}'); ?>";
                    PHP,
            ],
            'View/Compilers/Concerns/CompilesStyles.php' => [
                <<<'PHP'
                            return "style=\"<?php echo \Humbug\Illuminate\Support\Arr::toCssStyles{$expression} ?>\"";
                    PHP,
            ],
            'Mail/Markdown.php' => [
                <<<'PHP'
                                'new \Humbug\Illuminate\Support\EncodedHtmlString(%s)',
                    PHP,
            ],
            'View/DynamicComponent.php' => [
                <<<'PHP'
                            $template = <<<'EOF'
                    <?php
                    
                    \extract((new \Humbug\Illuminate\Support\Collection($attributes->getAttributes()))->mapWithKeys(function ($value, $key) {
                        return [\Humbug\Illuminate\Support\Str::camel(\str_replace([':', '.'], ' ', $key)) => $value];
                    })->all(), \EXTR_SKIP);
                    ?>
                    {{ props }}
                    <x-{{ component }} {{ bindings }} {{ attributes }}>
                    {{ slots }}
                    {{ defaultSlot }}
                    </x-{{ component }}>
                    EOF;
                    PHP,
            ],
        ];

        foreach ([self::LARAVEL_12, self::LARAVEL_13] as $fixtureSet) {
            foreach ($files as $file => $expectedPatchedLines) {
                yield $fixtureSet.': '.$file => [$fixtureSet, $file, $expectedPatchedLines];
            }
        }

        yield self::LARAVEL_12.': Database/Console/Seeds/SeedCommand.php' => [
            self::LARAVEL_12,
            'Database/Console/Seeds/SeedCommand.php',
            [
                <<<'PHP'
                                $class = 'Humbug\\Database\\Seeders\\'.$class;
                    PHP,
                <<<'PHP'
                            if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    PHP,
                <<<'PHP'
                                ['class', null, InputOption::VALUE_OPTIONAL, 'The class name of the root seeder', 'Humbug\Database\Seeders\DatabaseSeeder'],
                    PHP,
            ],
        ];

        yield self::LARAVEL_13.': Database/Console/Seeds/SeedCommand.php' => [
            self::LARAVEL_13,
            'Database/Console/Seeds/SeedCommand.php',
            [
                <<<'PHP'
                                        {--class=Humbug\\Database\\Seeders\\DatabaseSeeder : The class name of the root seeder}
                    PHP,
                <<<'PHP'
                                'Humbug\\Database\\Seeders\\DatabaseSeeder', 'DatabaseSeeder',
                    PHP,
                <<<'PHP'
                                $class = 'Humbug\\Database\\Seeders\\'.$class;
                    PHP,
                <<<'PHP'
                            if ($class === 'Humbug\Database\Seeders\DatabaseSeeder' &&
                    PHP,
            ],
        ];
    }

    private static function readVendoredFile(string $fixtureSet, string $filePath): string
    {
        if (!is_dir(self::FIXTURES_DIR.'/'.$fixtureSet.'/vendor')) {
            self::markTestSkipped(
                sprintf(
                    'The dependencies of the fixture set are not installed. Run "make fixtures/%s/vendor".',
                    $fixtureSet,
                ),
            );
        }

        return (string) file_get_contents($filePath);
    }

    private static function scope(
        string $filePath,
        string $contents,
        RecordingLogger $patcherLogger,
    ): string {
        $container = new Container();
        $bridge = new LaravelBridge();

        $scoperFactory = new StandardScoperFactory(
            $container->getConfigurationSymbolReflectorFactory(),
            $container->getParserFactory(),
            $container->getPrinterFactory(),
            $bridge,
            patcherLogger: $patcherLogger,
        );

        $scoper = $scoperFactory->createScoper(
            new Configuration(
                path: null,
                outputDir: null,
                prefix: 'Humbug',
                phpVersion: null,
                filesWithContents: [],
                excludedFilesWithContents: [],
                patcher: new PatcherChain($bridge->createPatchers()),
                symbolsConfiguration: SymbolsConfiguration::create(),
            ),
            new SymbolRecorder(),
        );

        return $scoper->scope($filePath, $contents);
    }
}
