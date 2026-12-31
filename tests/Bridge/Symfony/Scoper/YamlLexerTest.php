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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(YamlLexer::class)]
#[CoversClass(TextView::class)]
final class YamlLexerTest extends TestCase
{
    /**
     * @param array<int, string> $expected the values of the texts that are not empty by their offset in the file
     */
    #[DataProvider('contentsProvider')]
    public function test_it_finds_the_texts_that_may_hold_a_name(string $contents, array $expected): void
    {
        $actual = [];

        foreach (YamlLexer::lex($contents) as $view) {
            if ('' !== $view->value) {
                $actual[$view->getOffset(0)] = $view->value;
            }
        }

        self::assertSame($expected, $actual);
    }

    public static function contentsProvider(): iterable
    {
        yield 'plain scalars' => [
            <<<'YAML'
                service: App\Foo
                alias: App\Bar
                YAML,
            [
                0 => "service: App\\Foo\nalias: App\\Bar",
            ],
        ];

        yield 'single-quoted scalar' => [
            "text: 'It''s App\\Foo' \nnext: App\\Bar",
            [
                0 => 'text: ',
                7 => 'It\'s App\Foo',
                21 => " \nnext: App\\Bar",
            ],
        ];

        yield 'double-quoted scalar' => [
            <<<'YAML'
                text: "\x41pp\\Foo \"\u00E9\" \/\n"
                YAML,
            [
                0 => 'text: ',
                7 => 'App\Foo "é" / ',
            ],
        ];

        yield 'double-quoted scalar with a line break' => [
            <<<'YAML'
                text: "App\\\
                    Foo"
                YAML,
            [
                0 => 'text: ',
                7 => 'App\Foo',
            ],
        ];

        yield 'quoted keys' => [
            <<<'YAML'
                "App\\Foo": 'App\Bar'
                'App\Baz': ~
                YAML,
            [
                1 => 'App\Foo',
                11 => ' ',
                13 => 'App\Bar',
                21 => "\n",
                23 => 'App\Baz',
                32 => ' ~',
            ],
        ];

        yield 'quotes inside plain scalars' => [
            <<<'YAML'
                text: don't
                other: say "App\Foo"
                YAML,
            [
                0 => "text: don't\nother: say \"App\\Foo\"",
            ],
        ];

        yield 'unterminated quoted scalar' => [
            <<<'YAML'
                text: 'App\Foo
                YAML,
            [
                0 => 'text: ',
                7 => 'App\Foo',
            ],
        ];

        yield 'comments' => [
            <<<'YAML'
                # App\Comment
                service: App\Foo # App\Comment
                anchor: App\Bar#App\Baz
                YAML,
            [
                13 => "\nservice: App\\Foo ",
                44 => "\nanchor: App\\Bar#App\\Baz",
            ],
        ];

        yield 'byte order mark' => [
            "\u{FEFF}'App\\Foo': ~",
            [
                4 => 'App\Foo',
                13 => ' ~',
            ],
        ];

        yield 'byte order mark followed by a comment' => [
            "\u{FEFF}# App\\Comment\nservice: App\\Foo",
            [
                16 => "\nservice: App\\Foo",
            ],
        ];

        yield 'literal block scalar' => [
            <<<'YAML'
                text: |
                    # App\Foo
                    "App\Bar"
                next: ~
                YAML,
            [
                0 => 'text: ',
                7 => "\n    # App\\Foo\n    \"App\\Bar\"",
                35 => "\nnext: ~",
            ],
        ];

        yield 'folded block scalar with a header comment' => [
            <<<'YAML'
                text: >- # App\Comment
                    App\Foo
                YAML,
            [
                0 => 'text: ',
                22 => "\n    App\\Foo",
            ],
        ];

        yield 'block scalar with blank and more indented lines' => [
            <<<'YAML'
                text: |

                    App\Foo

                      App\Bar
                  # App\Comment
                YAML,
            [
                0 => 'text: ',
                7 => "\n\n    App\\Foo\n\n      App\\Bar",
                35 => "\n  ",
            ],
        ];

        yield 'block scalar with an indentation indicator' => [
            <<<'YAML'
                text: |2
                      # App\Foo
                  App\Bar
                # App\Comment
                YAML,
            [
                0 => 'text: ',
                8 => "\n      # App\\Foo\n  App\\Bar",
                34 => "\n",
            ],
        ];

        yield 'empty block scalar in a sequence' => [
            <<<'YAML'
                - first: |2
                  'App\Foo': ~
                YAML,
            [
                0 => '- first: ',
                11 => "\n  ",
                15 => 'App\Foo',
                24 => ' ~',
            ],
        ];

        yield 'block scalar in a sequence' => [
            <<<'YAML'
                - |
                  # App\Foo
                - 'App\Bar'
                YAML,
            [
                0 => '- ',
                3 => "\n  # App\\Foo",
                15 => "\n- ",
                19 => 'App\Bar',
            ],
        ];

        yield 'flow collections' => [
            <<<'YAML'
                key: ['App\Foo', App\Bar, {a: "App\\Baz"}] # App\Comment
                YAML,
            [
                0 => 'key: [',
                7 => 'App\Foo',
                15 => ', App\Bar, {a: ',
                31 => 'App\Baz',
                40 => '}] ',
            ],
        ];

        yield 'flow collection over several lines' => [
            <<<'YAML'
                key: [
                'App\Foo',
                # App\Comment
                "App\\Bar"]
                next: 'App\Baz'
                YAML,
            [
                0 => "key: [\n",
                8 => 'App\Foo',
                16 => ",\n",
                31 => "\n",
                33 => 'App\Bar',
                42 => "]\nnext: ",
                51 => 'App\Baz',
            ],
        ];

        yield 'anchor and tag before a scalar' => [
            <<<'YAML'
                key: &anchor !tag 'App\Foo'
                YAML,
            [
                0 => 'key: &anchor !tag ',
                19 => 'App\Foo',
            ],
        ];

        yield 'serialized objects' => [
            <<<'YAML'
                single: !php/object 'O:7:"App\Foo":0:{}'
                plain: !php/object O:7:"App\Foo":0:{}
                block: !php/object |
                    O:7:"App\Foo":0:{}
                next: App\Bar
                YAML,
            [
                0 => 'single: !php/object ',
                40 => "\nplain: !php/object ",
                78 => "\nblock: !php/object ",
                122 => "\nnext: App\\Bar",
            ],
        ];

        yield 'empty file' => [
            <<<'YAML'

                YAML,
            [],
        ];
    }

    #[DataProvider('backslashProvider')]
    public function test_a_backslash_is_written_as_the_style_of_the_scalar_requires(string $contents, string $expected): void
    {
        $actual = null;

        foreach (YamlLexer::lex($contents) as $view) {
            if ('App\Foo' === $view->value) {
                $actual = $view->encode('\\');
            }
        }

        self::assertSame($expected, $actual);
    }

    public static function backslashProvider(): iterable
    {
        yield 'plain scalar' => ['App\Foo', '\\'];
        yield 'single-quoted scalar' => ["'App\\Foo'", '\\'];
        yield 'double-quoted scalar' => ['"App\\\Foo"', '\\\\'];
    }
}
