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

use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(LaravelGeneratedCodePatcher::class)]
#[CoversClass(LaravelDirectory::class)]
#[CoversClass(LaravelFile::class)]
#[CoversClass(PhpStringLiterals::class)]
#[CoversClass(QuotedName::class)]
final class LaravelGeneratedCodePatcherTest extends TestCase
{
    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_classes_referenced_by_the_generated_code(
        string $filePath,
        string $prefix,
        string $contents,
        array $excludedNamespaces,
        array $excludedClasses,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = LaravelPatcherContextFactory::create($excludedNamespaces, $excludedClasses, $logger);

        $actual = (new LaravelGeneratedCodePatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'static call in an interpolated string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesLayouts.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo \Illuminate\View\Factory::parentPlaceholder('{$escapedLastSection}'); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo \Humbug\Illuminate\View\Factory::parentPlaceholder('{$escapedLastSection}'); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'class constant with escaped separators after a non-escaped leading separator' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesAuthorizations.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php if (app(\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->check{$expression}): ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php if (app(\Humbug\\Illuminate\\Contracts\\Auth\\Access\\Gate::class)->check{$expression}): ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'relative names made fully qualified' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/ComponentTagCompiler.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $view = "\$__env->getContainer()->make(Illuminate\\View\\Factory::class)->make('{$component}')";

                return '<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>';

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $view = "\$__env->getContainer()->make(\\Humbug\\Illuminate\\View\\Factory::class)->make('{$component}')";

                return '<?php if (isset($attributes) && $attributes instanceof \Humbug\Illuminate\View\ComponentAttributeBag): ?>';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'instantiations, with and without escaped separators' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesComponents.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php \$attributes ??= new \\Illuminate\\View\\ComponentAttributeBag;

                \$attributes = new \Illuminate\View\ComponentAttributeBag(\$__newAttributes);

                unset(\$__newAttributes); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php \$attributes ??= new \\Humbug\\Illuminate\\View\\ComponentAttributeBag;

                \$attributes = new \Humbug\Illuminate\View\ComponentAttributeBag(\$__newAttributes);

                unset(\$__newAttributes); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'format of the echos of the mails' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/Mail/Markdown.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $bladeCompiler->setEchoFormat('new \Illuminate\Support\EncodedHtmlString(%s)');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $bladeCompiler->setEchoFormat('new \Humbug\Illuminate\Support\EncodedHtmlString(%s)');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'nowdoc scoped by the PHP scoper' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/DynamicComponent.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                \extract((new \Humbug\Illuminate\Support\Collection($attributes->getAttributes()))->mapWithKeys(function ($value, $key) {
                    return [Illuminate\Support\Str::camel(\str_replace([':', '.'], ' ', $key)) => $value];
                })->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                EOF;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $template = <<<'EOF'
                <?php

                namespace Humbug;

                \extract((new \Humbug\Illuminate\Support\Collection($attributes->getAttributes()))->mapWithKeys(function ($value, $key) {
                    return [\Humbug\Illuminate\Support\Str::camel(\str_replace([':', '.'], ' ', $key)) => $value];
                })->all(), \EXTR_SKIP);
                ?>
                <x-{{ component }} {{ attributes }}>
                EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'heredoc' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/BladeCompiler.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return <<<EOT
                <?php if (\Illuminate\Support\Facades\Blade::check('{$name}')): ?>
                EOT;

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return <<<EOT
                <?php if (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}')): ?>
                EOT;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'prefix forming an escape sequence in an interpolated string' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesClasses.php',
            'prefix' => 'vendor\next',
            'contents' => <<<'PHP'
                <?php

                return "class=\"<?php echo \Illuminate\Support\Arr::toCssClasses{$expression}; ?>\"";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "class=\"<?php echo \\vendor\\next\Illuminate\Support\Arr::toCssClasses{$expression}; ?>\"";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'directive added to a new file of the compilers by a later version' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesNewDirectives.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo \Illuminate\Support\Number::format{$expression}; ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo \Humbug\Illuminate\Support\Number::format{$expression}; ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'split view package' => [
            'filePath' => 'vendor/illuminate/view/Compilers/Concerns/CompilesStyles.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "style=\"<?php echo \Illuminate\Support\Arr::toCssStyles{$expression} ?>\"";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "style=\"<?php echo \Humbug\Illuminate\Support\Arr::toCssStyles{$expression} ?>\"";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'split mail package' => [
            'filePath' => 'vendor/illuminate/mail/Markdown.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                $bladeCompiler->setEchoFormat('new \Illuminate\Support\EncodedHtmlString(%s)');

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                $bladeCompiler->setEchoFormat('new \Humbug\Illuminate\Support\EncodedHtmlString(%s)');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'names which are not class references' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/BladeCompiler.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                use Illuminate\Support\Str;

                // "\Illuminate\Support\Arr::first()"
                $pattern = '/\B@(@?\w+(?:::\w+)?)([ \t]*)(\( ( [\S\s]*? ) \))?/x';
                $namespace = '\\View\\Components\\';
                $message = 'See Illuminate\View\Factory for the details.';
                $class = Illuminate\View\Factory::class;

                return "<?php if (\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                use Illuminate\Support\Str;

                // "\Illuminate\Support\Arr::first()"
                $pattern = '/\B@(@?\w+(?:::\w+)?)([ \t]*)(\( ( [\S\s]*? ) \))?/x';
                $namespace = '\\View\\Components\\';
                $message = 'See Illuminate\View\Factory for the details.';
                $class = Illuminate\View\Factory::class;

                return "<?php if (\Humbug\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'already prefixed classes' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesLayouts.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo \Humbug\Illuminate\View\Factory::parentPlaceholder(Humbug\\Illuminate\\Support\\Str::random()); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo \Humbug\Illuminate\View\Factory::parentPlaceholder(Humbug\\Illuminate\\Support\\Str::random()); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded class' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesComponents.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php \$attributes = new \Illuminate\View\ComponentAttributeBag(\Illuminate\Support\Arr::wrap(\$__newAttributes)); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => ['Illuminate\View\ComponentAttributeBag'],
            'expected' => <<<'PHP'
                <?php

                return "<?php \$attributes = new \Illuminate\View\ComponentAttributeBag(\Humbug\Illuminate\Support\Arr::wrap(\$__newAttributes)); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'excluded namespace' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesComponents.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php \$attributes = new \Illuminate\View\ComponentAttributeBag(\Illuminate\Support\Arr::wrap(\$__newAttributes)); ?>";

                PHP,
            'excludedNamespaces' => ['Illuminate\View'],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php \$attributes = new \Illuminate\View\ComponentAttributeBag(\Humbug\Illuminate\Support\Arr::wrap(\$__newAttributes)); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'file expected to reference classes which references none' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesLayouts.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo \$__env->parentPlaceholder('{$escapedLastSection}'); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo \$__env->parentPlaceholder('{$escapedLastSection}'); ?>";

                PHP,
            'expectedWarnings' => [
                'Could not find a class referenced by the PHP code generated in "vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesLayouts.php". The Laravel views may fail with "Class "Illuminate\..." not found".',
            ],
        ];

        yield 'other file of the compilers which references no class' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Compilers/Concerns/CompilesJson.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo json_encode($parts[0], $options, $depth) ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo json_encode($parts[0], $options, $depth) ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'file of the view component outside of the compilers' => [
            'filePath' => 'vendor/laravel/framework/src/Illuminate/View/Factory.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php echo \Illuminate\View\Factory::parentPlaceholder(''); ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php echo \Illuminate\View\Factory::parentPlaceholder(''); ?>";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'application file with the same name' => [
            'filePath' => 'app/View/Compilers/BladeCompiler.php',
            'prefix' => 'Humbug',
            'contents' => <<<'PHP'
                <?php

                return "<?php if (\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";

                PHP,
            'excludedNamespaces' => [],
            'excludedClasses' => [],
            'expected' => <<<'PHP'
                <?php

                return "<?php if (\Illuminate\Support\Facades\Blade::check('{$name}')): ?>";

                PHP,
            'expectedWarnings' => [],
        ];
    }
}
