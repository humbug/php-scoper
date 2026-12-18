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

namespace Humbug\PhpScoper\Bridge\Laravel\Blade;

use Humbug\PhpScoper\Bridge\Laravel\QuotedName;
use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(BladePhpPrefixer::class)]
#[CoversClass(BladeSymbolPrefixer::class)]
#[CoversClass(QuotedName::class)]
final class BladePhpPrefixerTest extends TestCase
{
    /**
     * @param list<string> $importedAliases
     * @param list<string> $expectedAliases
     */
    #[DataProvider('codeProvider')]
    public function test_it_prefixes_the_names_of_php_code_and_finds_the_imported_aliases(
        string $code,
        bool $tagged,
        array $importedAliases,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
        array $expectedAliases,
    ): void {
        $prefixer = new BladePhpPrefixer(
            new BladeSymbolPrefixer(
                'Humbug',
                BladeSymbolReflectorFactory::create($symbolsConfiguration),
            ),
        );

        $actual = $prefixer->prefix($code, $tagged, $importedAliases);
        $actualAliases = $prefixer->findImportedAliases($code, $tagged);

        self::assertSame($expected, $actual);
        self::assertSame($expectedAliases, $actualAliases);
    }

    public static function codeProvider(): iterable
    {
        yield 'fully-qualified class' => [
            'code' => <<<'PHP'
                \App\Models\User::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                \Humbug\App\Models\User::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'qualified class, relative to the global namespace' => [
            'code' => <<<'PHP'
                Illuminate\Support\Js::from($data)
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                Humbug\Illuminate\Support\Js::from($data)
                PHP,
            'expectedAliases' => [],
        ];

        yield 'class constant' => [
            'code' => <<<'PHP'
                $status === App\Enums\Status::Draft || $class === \App\Models\Post::class
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                $status === Humbug\App\Enums\Status::Draft || $class === \Humbug\App\Models\Post::class
                PHP,
            'expectedAliases' => [],
        ];

        yield 'instantiation' => [
            'code' => <<<'PHP'
                new \App\View\Badge($post)
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                new \Humbug\App\View\Badge($post)
                PHP,
            'expectedAliases' => [],
        ];

        yield 'instanceof' => [
            'code' => <<<'PHP'
                $model instanceof App\Models\Post
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                $model instanceof Humbug\App\Models\Post
                PHP,
            'expectedAliases' => [],
        ];

        yield 'closure parameter types' => [
            'code' => <<<'PHP'
                array_map(fn (App\Models\Post $post, \App\Models\User ...$users) => $post->title, $posts)
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                array_map(fn (Humbug\App\Models\Post $post, \Humbug\App\Models\User ...$users) => $post->title, $posts)
                PHP,
            'expectedAliases' => [],
        ];

        yield 'caught exception' => [
            'code' => <<<'PHP'
                try { render(); } catch (\App\Exceptions\RenderingFailed $exception) { }
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                try { render(); } catch (\Humbug\App\Exceptions\RenderingFailed $exception) { }
                PHP,
            'expectedAliases' => [],
        ];

        yield 'namespaced function' => [
            'code' => <<<'PHP'
                \App\Support\format_price($price) . App\Support\format_date($date)
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                \Humbug\App\Support\format_price($price) . Humbug\App\Support\format_date($date)
                PHP,
            'expectedAliases' => [],
        ];

        yield 'namespaced constant' => [
            'code' => <<<'PHP'
                $price * \App\Support\TAX_RATE + App\Support\SHIPPING
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                $price * \Humbug\App\Support\TAX_RATE + Humbug\App\Support\SHIPPING
                PHP,
            'expectedAliases' => [],
        ];

        yield 'names of the global namespace' => [
            'code' => <<<'PHP'
                \Str::upper($name) . Str::lower($name) . \strlen($name) . \PHP_EOL . app()->version() . new \DateTimeImmutable()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                \Str::upper($name) . Str::lower($name) . \strlen($name) . \PHP_EOL . app()->version() . new \DateTimeImmutable()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'name relative to the current namespace' => [
            'code' => <<<'PHP'
                namespace\Models\Post::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                namespace\Models\Post::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'members with the name of a keyword or a namespace' => [
            'code' => <<<'PHP'
                $post->App\Models . $post?->new . Post::App
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                $post->App\Models . $post?->new . Post::App
                PHP,
            'expectedAliases' => [],
        ];

        yield 'names in a comment, an interpolated string and a heredoc' => [
            'code' => <<<'PHP'
                /* \App\Models\Post::count() */ "\App\Models\Post::count() $count" . <<<EOT
                \App\Models\Post::count()
                EOT
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                /* \App\Models\Post::count() */ "\App\Models\Post::count() $count" . <<<EOT
                \App\Models\Post::count()
                EOT
                PHP,
            'expectedAliases' => [],
        ];

        yield 'statements on several lines' => [
            'code' => <<<'PHP'

                    $posts = \App\Models\Post::query()
                        ->whereBelongsTo($user)
                        ->get();

                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'

                    $posts = \Humbug\App\Models\Post::query()
                        ->whereBelongsTo($user)
                        ->get();

                PHP,
            'expectedAliases' => [],
        ];

        yield 'code with tags' => [
            'code' => <<<'PHP'
                <?php echo \App\Models\Post::count(); ?>
                PHP,
            'tagged' => true,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                <?php echo \Humbug\App\Models\Post::count(); ?>
                PHP,
            'expectedAliases' => [],
        ];

        yield 'echo tag' => [
            'code' => <<<'PHP'
                <?= App\Models\Post::count() ?>
                PHP,
            'tagged' => true,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                <?= Humbug\App\Models\Post::count() ?>
                PHP,
            'expectedAliases' => [],
        ];

        yield 'already prefixed names' => [
            'code' => <<<'PHP'
                \Humbug\App\Models\Post::count() + Humbug\App\Support\total()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                \Humbug\App\Models\Post::count() + Humbug\App\Support\total()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'name starting like the prefix' => [
            'code' => <<<'PHP'
                \HumbugApp\Models\Post::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                \Humbug\HumbugApp\Models\Post::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'excluded class' => [
            'code' => <<<'PHP'
                \App\Models\Post::count() + \App\Models\User::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedClasses: SymbolRegistry::create(['App\Models\Post'])),
            'expected' => <<<'PHP'
                \App\Models\Post::count() + \Humbug\App\Models\User::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'internal class of a namespace' => [
            'code' => <<<'PHP'
                new \Random\Randomizer() . new \Random\Unknown()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                new \Random\Randomizer() . new \Humbug\Random\Unknown()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'excluded namespace' => [
            'code' => <<<'PHP'
                \App\Models\Post::count() + \App\Support\total() + \App\Support\TAX_RATE + \Acme\Post::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedNamespaces: NamespaceRegistry::create(['App'])),
            'expected' => <<<'PHP'
                \App\Models\Post::count() + \App\Support\total() + \App\Support\TAX_RATE + \Humbug\Acme\Post::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'excluded function' => [
            'code' => <<<'PHP'
                \App\Support\format_price($price) . \App\Support\format_date($date)
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedFunctions: SymbolRegistry::create(['App\Support\format_price'])),
            'expected' => <<<'PHP'
                \App\Support\format_price($price) . \Humbug\App\Support\format_date($date)
                PHP,
            'expectedAliases' => [],
        ];

        yield 'excluded constant' => [
            'code' => <<<'PHP'
                \App\Support\TAX_RATE + \App\Support\SHIPPING
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedConstants: SymbolRegistry::createForConstants(['App\Support\TAX_RATE'])),
            'expected' => <<<'PHP'
                \App\Support\TAX_RATE + \Humbug\App\Support\SHIPPING
                PHP,
            'expectedAliases' => [],
        ];

        yield 'exposed constant' => [
            'code' => <<<'PHP'
                \App\Support\TAX_RATE + \App\Support\SHIPPING
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(exposedConstants: SymbolRegistry::createForConstants(['App\Support\TAX_RATE'])),
            'expected' => <<<'PHP'
                \App\Support\TAX_RATE + \Humbug\App\Support\SHIPPING
                PHP,
            'expectedAliases' => [],
        ];

        yield 'exposed class' => [
            'code' => <<<'PHP'
                \App\Models\Post::count()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(exposedClasses: SymbolRegistry::create(['App\Models\Post'])),
            'expected' => <<<'PHP'
                \Humbug\App\Models\Post::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'name starting with an imported alias' => [
            'code' => <<<'PHP'
                Models\Post::count() + models\User::count() + \Models\Post::count() + Other\Models\Post::count()
                PHP,
            'tagged' => false,
            'importedAliases' => ['models'],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                Models\Post::count() + models\User::count() + \Humbug\Models\Post::count() + Humbug\Other\Models\Post::count()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'import' => [
            'code' => <<<'PHP'
                use App\Models\Post;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Humbug\App\Models\Post;
                PHP,
            'expectedAliases' => ['post'],
        ];

        yield 'import with a leading namespace separator and an alias' => [
            'code' => <<<'PHP'
                use \App\Models\Post as Article;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use \Humbug\App\Models\Post as Article;
                PHP,
            'expectedAliases' => ['article'],
        ];

        yield 'import of a namespace' => [
            'code' => <<<'PHP'
                use App\Models; echo Models\Post::count();
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Humbug\App\Models; echo Humbug\Models\Post::count();
                PHP,
            'expectedAliases' => ['models'],
        ];

        yield 'several imports in one statement' => [
            'code' => <<<'PHP'
                use App\Models\Post, App\Models\User as Author;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Humbug\App\Models\Post, Humbug\App\Models\User as Author;
                PHP,
            'expectedAliases' => ['post', 'author'],
        ];

        yield 'import of a function and of a constant' => [
            'code' => <<<'PHP'
                use function App\Support\format_price; use const App\Support\TAX_RATE;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use function Humbug\App\Support\format_price; use const Humbug\App\Support\TAX_RATE;
                PHP,
            'expectedAliases' => [],
        ];

        yield 'grouped import' => [
            'code' => <<<'PHP'
                use App\Models\{Post, User as Author, Blog\Comment};
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Humbug\App\Models\{Post, User as Author, Blog\Comment};
                PHP,
            'expectedAliases' => ['post', 'author', 'comment'],
        ];

        yield 'grouped import of several kinds' => [
            'code' => <<<'PHP'
                use App\Support\{Money, function format_price, const TAX_RATE};
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Humbug\App\Support\{Money, function format_price, const TAX_RATE};
                PHP,
            'expectedAliases' => ['money'],
        ];

        yield 'grouped import with an excluded class' => [
            'code' => <<<'PHP'
                use App\Models\{Post, User};
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedClasses: SymbolRegistry::create(['App\Models\User'])),
            'expected' => <<<'PHP'
                use App\Models\{Post, User};
                PHP,
            'expectedAliases' => ['post', 'user'],
        ];

        yield 'grouped import of an excluded namespace' => [
            'code' => <<<'PHP'
                use App\Models\{Post, User};
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedNamespaces: NamespaceRegistry::create(['App\Models'])),
            'expected' => <<<'PHP'
                use App\Models\{Post, User};
                PHP,
            'expectedAliases' => ['post', 'user'],
        ];

        yield 'import of a class of the global namespace' => [
            'code' => <<<'PHP'
                use Str;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                use Str;
                PHP,
            'expectedAliases' => ['str'],
        ];

        yield 'import of an excluded class' => [
            'code' => <<<'PHP'
                use App\Models\Post;
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedClasses: SymbolRegistry::create(['App\Models\Post'])),
            'expected' => <<<'PHP'
                use App\Models\Post;
                PHP,
            'expectedAliases' => ['post'],
        ];

        yield 'variables used by a closure' => [
            'code' => <<<'PHP'
                $total = function () use ($post) { return \App\Models\Post::count(); };
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                $total = function () use ($post) { return \Humbug\App\Models\Post::count(); };
                PHP,
            'expectedAliases' => [],
        ];

        yield 'import ended by the closing tag' => [
            'code' => <<<'PHP'
                <?php use App\Models\Post ?><?= \App\Models\User::count() ?>
                PHP,
            'tagged' => true,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                <?php use Humbug\App\Models\Post ?><?= \Humbug\App\Models\User::count() ?>
                PHP,
            'expectedAliases' => ['post'],
        ];

        yield 'class-like string' => [
            'code' => <<<'PHP'
                app('App\Services\Greeter')->greet()
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                app('Humbug\App\Services\Greeter')->greet()
                PHP,
            'expectedAliases' => [],
        ];

        yield 'class-like strings with a leading or escaped namespace separator' => [
            'code' => <<<'PHP'
                [app('\App\Services\Greeter'), app('App\\Services\\Greeter'), app("App\Services\Greeter"), app("App\\Services\\Greeter")]
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                [app('\Humbug\App\Services\Greeter'), app('Humbug\\App\\Services\\Greeter'), app("Humbug\App\Services\Greeter"), app("Humbug\\App\\Services\\Greeter")]
                PHP,
            'expectedAliases' => [],
        ];

        yield 'class-like string with a member' => [
            'code' => <<<'PHP'
                is_callable('App\Support\Money::format')
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                is_callable('Humbug\App\Support\Money::format')
                PHP,
            'expectedAliases' => [],
        ];

        yield 'class-like string as an array key and as a value' => [
            'code' => <<<'PHP'
                ['App\Models\Post' => 'posts', 'users' => 'App\Models\User']
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                ['Humbug\App\Models\Post' => 'posts', 'users' => 'Humbug\App\Models\User']
                PHP,
            'expectedAliases' => [],
        ];

        yield 'strings which are not class-like' => [
            'code' => <<<'PHP'
                [__('Posts\Latest posts'), 'C:\Program Files\App', 'App\Models\\', '\Post', 'config', '', 'It\'s\Here']
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                [__('Posts\Latest posts'), 'C:\Program Files\App', 'App\Models\\', '\Post', 'config', '', 'It\'s\Here']
                PHP,
            'expectedAliases' => [],
        ];

        yield 'concatenated strings' => [
            'code' => <<<'PHP'
                'App\Models\\'.$model . 'App\Models' . $suffix . 'App\Suffix'
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                'App\Models\\'.$model . 'App\Models' . $suffix . 'App\Suffix'
                PHP,
            'expectedAliases' => [],
        ];

        yield 'date formats' => [
            'code' => <<<'PHP'
                [$post->created_at->format('H\hi'), date('Y\Wo', $time), \date('d\m\Y'), $date->translatedFormat('j\e'), Carbon::createFromFormat('H\hi', $time), title('App\Title')]
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                [$post->created_at->format('H\hi'), date('Y\Wo', $time), \date('d\m\Y'), $date->translatedFormat('j\e'), Carbon::createFromFormat('H\hi', $time), title('Humbug\App\Title')]
                PHP,
            'expectedAliases' => [],
        ];

        yield 'string with an escape sequence in double quotes' => [
            'code' => <<<'PHP'
                app("App\nested\Greeter") . app("App\Nested\Greeter")
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                app("App\nested\Greeter") . app("Humbug\App\Nested\Greeter")
                PHP,
            'expectedAliases' => [],
        ];

        yield 'already prefixed string' => [
            'code' => <<<'PHP'
                app('Humbug\App\Services\Greeter')
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                app('Humbug\App\Services\Greeter')
                PHP,
            'expectedAliases' => [],
        ];

        yield 'string naming an excluded symbol' => [
            'code' => <<<'PHP'
                [app('App\Services\Greeter'), app('App\Services\Mailer'), 'Random\Randomizer']
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedClasses: SymbolRegistry::create(['App\Services\Greeter'])),
            'expected' => <<<'PHP'
                [app('App\Services\Greeter'), app('Humbug\App\Services\Mailer'), 'Random\Randomizer']
                PHP,
            'expectedAliases' => [],
        ];

        yield 'string naming a symbol of an excluded namespace' => [
            'code' => <<<'PHP'
                app('App\Services\Greeter')
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(excludedNamespaces: NamespaceRegistry::create(['App'])),
            'expected' => <<<'PHP'
                app('App\Services\Greeter')
                PHP,
            'expectedAliases' => [],
        ];

        yield 'unterminated string' => [
            'code' => <<<'PHP'
                app('App\Services\Greeter)->greet(\App\Models\Post::first())
                PHP,
            'tagged' => false,
            'importedAliases' => [],
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'PHP'
                app('App\Services\Greeter)->greet(\App\Models\Post::first())
                PHP,
            'expectedAliases' => [],
        ];
    }
}
