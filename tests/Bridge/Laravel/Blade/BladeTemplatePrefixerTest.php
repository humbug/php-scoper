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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(BladeTemplatePrefixer::class)]
#[CoversClass(BladeLexer::class)]
#[CoversClass(BladePhpPrefixer::class)]
#[CoversClass(BladeSymbolPrefixer::class)]
#[CoversClass(BladeUseDirectivePrefixer::class)]
final class BladeTemplatePrefixerTest extends TestCase
{
    #[DataProvider('templateProvider')]
    public function test_it_prefixes_the_names_referenced_by_the_code_of_a_template(
        string $template,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
    ): void {
        $prefixer = new BladeTemplatePrefixer(
            'Humbug',
            BladeSymbolReflectorFactory::create($symbolsConfiguration),
        );

        $actual = $prefixer->prefix($template);

        self::assertSame($expected, $actual);
    }

    public static function templateProvider(): iterable
    {
        yield 'echos' => [
            'template' => <<<'BLADE'
                <p>{{ \App\Models\User::count() }} users</p>
                <script>const posts = {{ Illuminate\Support\Js::from($posts) }};</script>
                {!! App\Support\Markdown::render($body) !!}
                {{{ App\Support\Legacy::title() }}}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                <p>{{ \Humbug\App\Models\User::count() }} users</p>
                <script>const posts = {{ Humbug\Illuminate\Support\Js::from($posts) }};</script>
                {!! Humbug\App\Support\Markdown::render($body) !!}
                {{{ Humbug\App\Support\Legacy::title() }}}

                BLADE,
        ];

        yield 'directive arguments' => [
            'template' => <<<'BLADE'
                @if(App\Models\Post::count() > 0 && $status === \App\Enums\Status::Draft)
                    @foreach (\App\Models\Post::all() as $post)
                        @include('posts.row', ['badge' => new App\View\Badge($post)])
                        @datetime(App\Support\Clock::now())
                    @endforeach
                @endif
                @php($total = \App\Models\Post::count())

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @if(Humbug\App\Models\Post::count() > 0 && $status === \Humbug\App\Enums\Status::Draft)
                    @foreach (\Humbug\App\Models\Post::all() as $post)
                        @include('posts.row', ['badge' => new Humbug\App\View\Badge($post)])
                        @datetime(Humbug\App\Support\Clock::now())
                    @endforeach
                @endif
                @php($total = \Humbug\App\Models\Post::count())

                BLADE,
        ];

        yield 'php block' => [
            'template' => <<<'BLADE'
                @php
                    use App\Models\Post;

                    $posts = Post::query()->latest()->get();
                    $author = \App\Models\User::find($id);
                @endphp
                <p>{{ $author->name }}</p>

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @php
                    use Humbug\App\Models\Post;

                    $posts = Post::query()->latest()->get();
                    $author = \Humbug\App\Models\User::find($id);
                @endphp
                <p>{{ $author->name }}</p>

                BLADE,
        ];

        yield 'php tags' => [
            'template' => <<<'BLADE'
                <?php
                    $posts = \App\Models\Post::all();
                ?>
                <p><?= App\Support\Money::format($total) ?></p>
                <?php foreach ($posts as $post): ?>
                    <li>{{ $post->title }}</li>
                <?php endforeach; ?>

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                <?php
                    $posts = \Humbug\App\Models\Post::all();
                ?>
                <p><?= Humbug\App\Support\Money::format($total) ?></p>
                <?php foreach ($posts as $post): ?>
                    <li>{{ $post->title }}</li>
                <?php endforeach; ?>

                BLADE,
        ];

        yield 'template starting with a php tag which is not closed' => [
            'template' => <<<'BLADE'
                <?php

                echo \App\Models\Post::count();

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                <?php

                echo \Humbug\App\Models\Post::count();

                BLADE,
        ];

        yield 'bound component attributes' => [
            'template' => <<<'BLADE'
                <x-alert :type="App\Enums\AlertType::Error" :user='\App\Models\User::first()' title="App\Models\Title" ::escaped="App\Js::value">
                    <x-slot:footer :links="App\Support\Footer::links()"></x-slot:footer>
                </x-alert>
                <x-badge
                    @class(['wide' => App\Support\Layout::isWide()])
                    {{ $attributes->merge(['data-kind' => App\Enums\Kind::Default->value]) }}
                    label="{{ App\Support\Label::for($post) }}"
                />

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                <x-alert :type="Humbug\App\Enums\AlertType::Error" :user='\Humbug\App\Models\User::first()' title="App\Models\Title" ::escaped="App\Js::value">
                    <x-slot:footer :links="Humbug\App\Support\Footer::links()"></x-slot:footer>
                </x-alert>
                <x-badge
                    @class(['wide' => Humbug\App\Support\Layout::isWide()])
                    {{ $attributes->merge(['data-kind' => Humbug\App\Enums\Kind::Default->value]) }}
                    label="{{ Humbug\App\Support\Label::for($post) }}"
                />

                BLADE,
        ];

        yield 'use directives' => [
            'template' => <<<'BLADE'
                @use('App\Models\Post')
                @use('App\Models\User', 'Author')
                @use('App\Enums')
                @use('App\Support\{Money, Clock as Time}')
                @use('function App\Support\format_price')
                {{ Post::count() }} {{ Author::count() }} {{ Enums\Status::Draft->value }}
                {{ Money\Currency::default() }} {{ Time\Zone::default() }} {{ format_price($price) }}
                {{ Support\Money::zero() }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @use('Humbug\App\Models\Post')
                @use('Humbug\App\Models\User', 'Author')
                @use('Humbug\App\Enums')
                @use('Humbug\App\Support\{Money, Clock as Time}')
                @use('function Humbug\App\Support\format_price')
                {{ Post::count() }} {{ Author::count() }} {{ Enums\Status::Draft->value }}
                {{ Money\Currency::default() }} {{ Time\Zone::default() }} {{ format_price($price) }}
                {{ Humbug\Support\Money::zero() }}

                BLADE,
        ];

        yield 'alias imported by the PHP code of another region' => [
            'template' => <<<'BLADE'
                {{ Models\Post::count() }}
                @php
                    use App\Models;
                @endphp
                <?php use App\Enums as E; ?>
                @if(E\Status::Draft === $status && Models\User::count() > 0) @endif

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ Models\Post::count() }}
                @php
                    use Humbug\App\Models;
                @endphp
                <?php use Humbug\App\Enums as E; ?>
                @if(E\Status::Draft === $status && Models\User::count() > 0) @endif

                BLADE,
        ];

        yield 'inject directives' => [
            'template' => <<<'BLADE'
                @inject('greeter', 'App\Services\Greeter')
                @inject('mailer', "App\\Services\\Mailer")
                @inject('clock', App\Services\Clock::class)
                @inject('config', 'config')

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @inject('greeter', 'Humbug\App\Services\Greeter')
                @inject('mailer', "Humbug\\App\\Services\\Mailer")
                @inject('clock', Humbug\App\Services\Clock::class)
                @inject('config', 'config')

                BLADE,
        ];

        yield 'names of the global namespace' => [
            'template' => <<<'BLADE'
                {{ Str::upper($name) }} {{ \Route::has('login') }} {{ app()->version() }} {{ \strlen($name) }} {{ \PHP_VERSION }}
                @if(\Auth::check() && config('app.debug')) @endif
                @inject('router', 'router')
                @use('Str')

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ Str::upper($name) }} {{ \Route::has('login') }} {{ app()->version() }} {{ \strlen($name) }} {{ \PHP_VERSION }}
                @if(\Auth::check() && config('app.debug')) @endif
                @inject('router', 'router')
                @use('Str')

                BLADE,
        ];

        yield 'namespaced functions and constants' => [
            'template' => <<<'BLADE'
                {{ \App\Support\format_price($price) }} {{ Illuminate\Support\enum_value($status) }}
                {{ \App\Support\TAX_RATE }} {{ App\Support\SHIPPING * 2 }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ \Humbug\App\Support\format_price($price) }} {{ Humbug\Illuminate\Support\enum_value($status) }}
                {{ \Humbug\App\Support\TAX_RATE }} {{ Humbug\App\Support\SHIPPING * 2 }}

                BLADE,
        ];

        yield 'class-like strings in code' => [
            'template' => <<<'BLADE'
                {{ app('App\Services\Greeter')->greet() }}
                @can('create', 'App\Models\Post') @endcan
                {{ $post->created_at->format('H\hi') }} {{ 'App\Models\\' . $model . 'App\Suffix' }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ app('Humbug\App\Services\Greeter')->greet() }}
                @can('create', 'Humbug\App\Models\Post') @endcan
                {{ $post->created_at->format('H\hi') }} {{ 'App\Models\\' . $model . 'App\Suffix' }}

                BLADE,
        ];

        yield 'text outside of the code' => [
            'template' => <<<'BLADE'
                <p>See App\Models\Post::count() and \App\Models\User.</p>
                <a href="mailto:jane@example.com (App\Models\User::first())">Jane</a>
                <div :class="{ active: App\Models\Post::isActive }" @click="open(App\Models\Post::class)" x-data="App\Models\Post::data()"></div>
                <script>
                    const model = 'App\Models\Post';
                    import('App\Models\Post');
                </script>
                <style>.title::after { content: "App\Models\Post::count()"; }</style>

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                <p>See App\Models\Post::count() and \App\Models\User.</p>
                <a href="mailto:jane@example.com (App\Models\User::first())">Jane</a>
                <div :class="{ active: App\Models\Post::isActive }" @click="open(App\Models\Post::class)" x-data="App\Models\Post::data()"></div>
                <script>
                    const model = 'App\Models\Post';
                    import('App\Models\Post');
                </script>
                <style>.title::after { content: "App\Models\Post::count()"; }</style>

                BLADE,
        ];

        yield 'comments' => [
            'template' => <<<'BLADE'
                {{-- {{ \App\Models\Post::count() }} @if(App\Models\Post::count()) --}}
                {{--
                    <?php echo \App\Models\Post::count(); ?>
                    <x-alert :type="App\Enums\AlertType::Error" />
                --}}
                {{ \App\Models\User::count() }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{-- {{ \App\Models\Post::count() }} @if(App\Models\Post::count()) --}}
                {{--
                    <?php echo \App\Models\Post::count(); ?>
                    <x-alert :type="App\Enums\AlertType::Error" />
                --}}
                {{ \Humbug\App\Models\User::count() }}

                BLADE,
        ];

        yield 'verbatim block' => [
            'template' => <<<'BLADE'
                @verbatim
                    {{ \App\Models\Post::count() }} @if(App\Models\Post::count()) @endif
                    @php echo \App\Models\Post::count(); @endphp
                    <?php echo \App\Models\Post::count(); ?>
                    <x-alert :type="App\Enums\AlertType::Error" />
                @endverbatim
                {{ \App\Models\User::count() }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @verbatim
                    {{ \App\Models\Post::count() }} @if(App\Models\Post::count()) @endif
                    @php echo \App\Models\Post::count(); @endphp
                    <?php echo \App\Models\Post::count(); ?>
                    <x-alert :type="App\Enums\AlertType::Error" />
                @endverbatim
                {{ \Humbug\App\Models\User::count() }}

                BLADE,
        ];

        yield 'escaped constructs' => [
            'template' => <<<'BLADE'
                @{{ \App\Models\Post::count() }} @{!! App\Models\Post::count() !!}
                @@if(App\Models\Post::count()) @@use('App\Models\Post') @@inject('posts', 'App\Models\Post')
                @@php echo \App\Models\Post::count(); @endphp

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @{{ \App\Models\Post::count() }} @{!! App\Models\Post::count() !!}
                @@if(App\Models\Post::count()) @@use('App\Models\Post') @@inject('posts', 'App\Models\Post')
                @@php echo \App\Models\Post::count(); @endphp

                BLADE,
        ];

        yield 'unterminated constructs' => [
            'template' => <<<'BLADE'
                {{ \App\Models\Post::count()
                {!! \App\Models\Post::count()
                @if(\App\Models\Post::count()
                @php echo \App\Models\Post::count();
                <x-alert :type="App\Enums\AlertType::Error"

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ \App\Models\Post::count()
                {!! \App\Models\Post::count()
                @if(\App\Models\Post::count()
                @php echo \App\Models\Post::count();
                <x-alert :type="App\Enums\AlertType::Error"

                BLADE,
        ];

        yield 'code which cannot be parsed' => [
            'template' => <<<'BLADE'
                {{ \App\Models\Post::count( }} {{ 'unterminated \App\Models\Post::count() }}
                @if(\App\Models\Post::count() >) @endif

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                {{ \Humbug\App\Models\Post::count( }} {{ 'unterminated \App\Models\Post::count() }}
                @if(\Humbug\App\Models\Post::count() >) @endif

                BLADE,
        ];

        yield 'Windows line endings and no final line ending' => [
            'template' => "<p>\r\n{{ \\App\\Models\\Post::count() }}\r\n</p>",
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => "<p>\r\n{{ \\Humbug\\App\\Models\\Post::count() }}\r\n</p>",
        ];

        yield 'already prefixed names' => [
            'template' => <<<'BLADE'
                @use('Humbug\App\Models\Post')
                @inject('greeter', 'Humbug\App\Services\Greeter')
                {{ \Humbug\App\Models\User::count() }} {{ Humbug\Illuminate\Support\Js::from($posts) }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'expected' => <<<'BLADE'
                @use('Humbug\App\Models\Post')
                @inject('greeter', 'Humbug\App\Services\Greeter')
                {{ \Humbug\App\Models\User::count() }} {{ Humbug\Illuminate\Support\Js::from($posts) }}

                BLADE,
        ];

        yield 'excluded classes' => [
            'template' => <<<'BLADE'
                @use('App\Models\Post')
                @use('App\Models\User')
                @inject('greeter', 'App\Services\Greeter')
                @inject('mailer', 'App\Services\Mailer')
                {{ \App\Models\Post::count() }} {{ \App\Models\User::count() }}
                <x-alert :post="App\Models\Post::first()" :user="App\Models\User::first()" />
                <?= \Random\Randomizer::class ?> <?= \Random\Unknown::class ?>

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Models\Post', 'App\Services\Greeter']),
            ),
            'expected' => <<<'BLADE'
                @use('App\Models\Post')
                @use('Humbug\App\Models\User')
                @inject('greeter', 'App\Services\Greeter')
                @inject('mailer', 'Humbug\App\Services\Mailer')
                {{ \App\Models\Post::count() }} {{ \Humbug\App\Models\User::count() }}
                <x-alert :post="App\Models\Post::first()" :user="Humbug\App\Models\User::first()" />
                <?= \Random\Randomizer::class ?> <?= \Humbug\Random\Unknown::class ?>

                BLADE,
        ];

        yield 'excluded namespaces' => [
            'template' => <<<'BLADE'
                @use('App\Models\Post')
                @use('Acme\Models\Post', 'AcmePost')
                @inject('greeter', 'App\Services\Greeter')
                {{ \App\Models\Post::count() }} {{ App\Support\format_price($price) }} {{ \Acme\Models\Post::count() }}
                {{ Illuminate\Support\Js::from($posts) }} {{ Illuminate\View\Factory::class }}

                BLADE,
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['App', 'Illuminate\Support']),
            ),
            'expected' => <<<'BLADE'
                @use('App\Models\Post')
                @use('Humbug\Acme\Models\Post', 'AcmePost')
                @inject('greeter', 'App\Services\Greeter')
                {{ \App\Models\Post::count() }} {{ App\Support\format_price($price) }} {{ \Humbug\Acme\Models\Post::count() }}
                {{ Illuminate\Support\Js::from($posts) }} {{ Humbug\Illuminate\View\Factory::class }}

                BLADE,
        ];
    }
}
