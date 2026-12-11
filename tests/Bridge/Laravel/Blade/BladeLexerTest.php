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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_map;
use function implode;

/**
 * @internal
 */
#[CoversClass(BladeLexer::class)]
#[CoversClass(BladeSegment::class)]
final class BladeLexerTest extends TestCase
{
    /**
     * @param list<BladeSegment> $expected
     */
    #[DataProvider('templateProvider')]
    public function test_it_splits_a_template_into_text_and_code(
        string $template,
        array $expected,
    ): void {
        $actual = BladeLexer::lex($template);

        self::assertEquals($expected, $actual);
        self::assertSame(
            $template,
            implode(
                '',
                array_map(
                    static fn (BladeSegment $segment) => $segment->contents,
                    $actual,
                ),
            ),
        );
    }

    public static function templateProvider(): iterable
    {
        yield 'empty template' => [
            'template' => '',
            'expected' => [],
        ];

        yield 'markup only' => [
            'template' => '<p>Hello</p>',
            'expected' => [
                self::text('<p>Hello</p>'),
            ],
        ];

        yield 'echo' => [
            'template' => '<p>{{ $user->name }}</p>',
            'expected' => [
                self::text('<p>{{'),
                self::php(' $user->name '),
                self::text('}}</p>'),
            ],
        ];

        yield 'echo on several lines' => [
            'template' => "{{\n    \$user->name\n}}",
            'expected' => [
                self::text('{{'),
                self::php("\n    \$user->name\n"),
                self::text('}}'),
            ],
        ];

        yield 'unescaped echo' => [
            'template' => '{!! $html !!}',
            'expected' => [
                self::text('{!!'),
                self::php(' $html '),
                self::text('!!}'),
            ],
        ];

        yield 'legacy escaped echo' => [
            'template' => '{{{ $name }}}',
            'expected' => [
                self::text('{{{'),
                self::php(' $name '),
                self::text('}}}'),
            ],
        ];

        yield 'consecutive echos' => [
            'template' => '{{ $first }}{!! $second !!}',
            'expected' => [
                self::text('{{'),
                self::php(' $first '),
                self::text('}}{!!'),
                self::php(' $second '),
                self::text('!!}'),
            ],
        ];

        yield 'echo escaped with an at sign' => [
            'template' => '@{{ $name }} {{ $name }}',
            'expected' => [
                self::text('@{{ $name }} {{'),
                self::php(' $name '),
                self::text('}}'),
            ],
        ];

        yield 'unescaped echo escaped with an at sign' => [
            'template' => '@{!! $html !!}',
            'expected' => [
                self::text('@{!! $html !!}'),
            ],
        ];

        yield 'unterminated echo' => [
            'template' => '<p>{{ $user->name </p>',
            'expected' => [
                self::text('<p>{{ $user->name </p>'),
            ],
        ];

        yield 'comment' => [
            'template' => '{{-- {{ $hidden }} @if($hidden) --}}{{ $shown }}',
            'expected' => [
                self::text('{{-- {{ $hidden }} @if($hidden) --}}{{'),
                self::php(' $shown '),
                self::text('}}'),
            ],
        ];

        yield 'unterminated comment' => [
            'template' => '{{-- {{ $shown }}',
            'expected' => [
                self::text('{{'),
                self::php('-- {{ $shown '),
                self::text('}}'),
            ],
        ];

        yield 'directive with arguments' => [
            'template' => '@if($user->isAdmin()) admin @endif',
            'expected' => [
                self::text('@if'),
                self::php('($user->isAdmin())'),
                self::text(' admin @endif'),
            ],
        ];

        yield 'directive with a space before its arguments' => [
            'template' => '@foreach ($users as $user) @endforeach',
            'expected' => [
                self::text('@foreach '),
                self::php('($users as $user)'),
                self::text(' @endforeach'),
            ],
        ];

        yield 'directive with parentheses in a string of its arguments' => [
            'template' => <<<'BLADE'
                @if(str_contains($name, ')') || $name === "(\")") yes @endif
                BLADE,
            'expected' => [
                self::text('@if'),
                self::php(<<<'PHP'
                    (str_contains($name, ')') || $name === "(\")")
                    PHP),
                self::text(' yes @endif'),
            ],
        ];

        yield 'directive with arguments on several lines' => [
            'template' => "@include('partial', [\n    'user' => \$user,\n])",
            'expected' => [
                self::text('@include'),
                self::php("('partial', [\n    'user' => \$user,\n])"),
            ],
        ];

        yield 'custom directive' => [
            'template' => '@datetime($post->created_at)',
            'expected' => [
                self::text('@datetime'),
                self::php('($post->created_at)'),
            ],
        ];

        yield 'namespaced directive' => [
            'template' => '@acme::badge($post)',
            'expected' => [
                self::text('@acme::badge'),
                self::php('($post)'),
            ],
        ];

        yield 'directive without arguments' => [
            'template' => "@csrf\n(not arguments) @endif",
            'expected' => [
                self::text("@csrf\n(not arguments) @endif"),
            ],
        ];

        yield 'parentheses on the line of a directive without arguments' => [
            'template' => '@else (read as arguments)',
            'expected' => [
                self::text('@else '),
                self::php('(read as arguments)'),
            ],
        ];

        yield 'escaped directive' => [
            'template' => '@@if($documented) @if($compiled)',
            'expected' => [
                self::text('@@if($documented) @if'),
                self::php('($compiled)'),
            ],
        ];

        yield 'directive with unbalanced parentheses' => [
            'template' => '@if($user->isAdmin() admin {{ $name }}',
            'expected' => [
                self::text('@if($user->isAdmin() admin {{'),
                self::php(' $name '),
                self::text('}}'),
            ],
        ];

        yield 'at sign which does not start a directive' => [
            'template' => 'jane@example.com (work) <button @click="open()">',
            'expected' => [
                self::text('jane@example.com (work) <button @click="open()">'),
            ],
        ];

        yield 'use directive' => [
            'template' => <<<'BLADE'
                @use('App\Models\Post', 'Article')
                BLADE,
            'expected' => [
                self::text('@use'),
                new BladeSegment(BladeSegmentType::UseArguments, <<<'BLADE'
                    ('App\Models\Post', 'Article')
                    BLADE),
            ],
        ];

        yield 'php block' => [
            'template' => "@php\n    \$total = count(\$items);\n@endphp\n<p>{{ \$total }}</p>",
            'expected' => [
                self::text('@php'),
                self::php("\n    \$total = count(\$items);\n"),
                self::text("@endphp\n<p>{{"),
                self::php(' $total '),
                self::text('}}</p>'),
            ],
        ];

        yield 'php block containing Blade constructs' => [
            'template' => '@php $pattern = "{{ @if(x) }}"; @endphp',
            'expected' => [
                self::text('@php'),
                self::php(' $pattern = "{{ @if(x) }}"; '),
                self::text('@endphp'),
            ],
        ];

        yield 'inline php directive' => [
            'template' => '@php($total = 0)',
            'expected' => [
                self::text('@php'),
                self::php('($total = 0)'),
            ],
        ];

        yield 'escaped php block' => [
            'template' => '@@php $documented @endphp',
            'expected' => [
                self::text('@@php $documented @endphp'),
            ],
        ];

        yield 'unterminated php block' => [
            'template' => '@php $total = 0;',
            'expected' => [
                self::text('@php $total = 0;'),
            ],
        ];

        yield 'verbatim block' => [
            'template' => '@verbatim {{ name }} @if(x) <?php echo 1; ?> @endverbatim {{ $name }}',
            'expected' => [
                self::text('@verbatim {{ name }} @if(x) <?php echo 1; ?> @endverbatim {{'),
                self::php(' $name '),
                self::text('}}'),
            ],
        ];

        yield 'unterminated verbatim block' => [
            'template' => '@verbatim {{ $name }}',
            'expected' => [
                self::text('@verbatim {{'),
                self::php(' $name '),
                self::text('}}'),
            ],
        ];

        yield 'php tags' => [
            'template' => "<?php \$total = 0; ?>\n<p><?= \$total ?></p>",
            'expected' => [
                self::taggedPhp('<?php $total = 0; ?>'."\n"),
                self::text('<p>'),
                self::taggedPhp('<?= $total ?>'),
                self::text('</p>'),
            ],
        ];

        yield 'php tag containing a closing tag in a string and Blade constructs' => [
            'template' => '<?php echo "?> {{ $notAnEcho }}"; ?>{{ $name }}',
            'expected' => [
                self::taggedPhp('<?php echo "?> {{ $notAnEcho }}"; ?>'),
                self::text('{{'),
                self::php(' $name '),
                self::text('}}'),
            ],
        ];

        yield 'php tag not closed' => [
            'template' => "<p></p>\n<?php\n\$total = 0;\n",
            'expected' => [
                self::text("<p></p>\n"),
                self::taggedPhp("<?php\n\$total = 0;\n"),
            ],
        ];

        yield 'XML declaration' => [
            'template' => '<?xml version="1.0"?><feed>{{ $title }}</feed>',
            'expected' => [
                self::text('<?xml version="1.0"?><feed>{{'),
                self::php(' $title '),
                self::text('}}</feed>'),
            ],
        ];

        yield 'component tag with bound attributes' => [
            'template' => <<<'BLADE'
                <x-alert type="error" :message="$message" :dismissible='$user->can("dismiss")' />
                BLADE,
            'expected' => [
                self::text('<x-alert type="error" :message="'),
                self::php('$message'),
                self::text('" :dismissible=\''),
                self::php('$user->can("dismiss")'),
                self::text('\' />'),
            ],
        ];

        yield 'opening component tag on several lines' => [
            'template' => "<x-card\n    :post=\"\$post\"\n    class=\"wide\"\n>\n</x-card>",
            'expected' => [
                self::text("<x-card\n    :post=\""),
                self::php('$post'),
                self::text("\"\n    class=\"wide\"\n>\n</x-card>"),
            ],
        ];

        yield 'namespaced component and slot tags' => [
            'template' => '<x-mail::button :url="$url"><x-slot:icon :size="$size"></x-slot:icon></x-mail::button>',
            'expected' => [
                self::text('<x-mail::button :url="'),
                self::php('$url'),
                self::text('"><x-slot:icon :size="'),
                self::php('$size'),
                self::text('"></x-slot:icon></x-mail::button>'),
            ],
        ];

        yield 'component tag with other kinds of attributes' => [
            'template' => <<<'BLADE'
                <x-alert ::escaped="notPhp" :$short title="{{ $title }}" @class(['wide' => $wide]) {{ $attributes->merge(['id' => $id]) }} disabled>
                BLADE,
            'expected' => [
                self::text('<x-alert ::escaped="notPhp" :$short title="{{'),
                self::php(' $title '),
                self::text('}}" @class'),
                self::php("(['wide' => \$wide])"),
                self::text(' {{'),
                self::php(" \$attributes->merge(['id' => \$id]) "),
                self::text('}} disabled>'),
            ],
        ];

        yield 'bound attribute of a tag which is not a component' => [
            'template' => '<div :class="{ active: isActive }"></div>',
            'expected' => [
                self::text('<div :class="{ active: isActive }"></div>'),
            ],
        ];

        yield 'unterminated component tag' => [
            'template' => '<x-alert :message="$message"',
            'expected' => [
                self::text('<x-alert :message="$message"'),
            ],
        ];
    }

    private static function text(string $contents): BladeSegment
    {
        return new BladeSegment(BladeSegmentType::Text, $contents);
    }

    private static function php(string $contents): BladeSegment
    {
        return new BladeSegment(BladeSegmentType::Php, $contents);
    }

    private static function taggedPhp(string $contents): BladeSegment
    {
        return new BladeSegment(BladeSegmentType::TaggedPhp, $contents);
    }
}
