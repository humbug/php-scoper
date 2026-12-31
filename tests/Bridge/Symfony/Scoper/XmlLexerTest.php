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
#[CoversClass(XmlLexer::class)]
#[CoversClass(TextView::class)]
final class XmlLexerTest extends TestCase
{
    /**
     * @param array<int, string> $expected the values of the texts that are not empty by their offset in the file
     */
    #[DataProvider('contentsProvider')]
    public function test_it_finds_the_texts_that_may_hold_a_name(string $contents, array $expected): void
    {
        $actual = [];

        foreach (XmlLexer::lex($contents) as $view) {
            if ('' !== $view->value) {
                $actual[$view->getOffset(0)] = $view->value;
            }
        }

        self::assertSame($expected, $actual);
    }

    public static function contentsProvider(): iterable
    {
        yield 'text and entities' => [
            <<<'XML'
                <argument>&#x41;pp\Foo &amp; &quot;App\Bar&quot;</argument>
                XML,
            [
                10 => 'App\Foo & "App\Bar"',
            ],
        ];

        yield 'unknown entity' => [
            <<<'XML'
                <argument>&unknown; App\Foo</argument>
                XML,
            [
                10 => '&unknown; App\Foo',
            ],
        ];

        yield 'attributes in both quote styles' => [
            <<<'XML'
                <service id="App\Foo" class = 'App\Bar' label="it's &lt;App\Baz&gt;"/>
                XML,
            [
                13 => 'App\Foo',
                31 => 'App\Bar',
                47 => 'it\'s <App\Baz>',
            ],
        ];

        yield 'attributes over several lines' => [
            <<<'XML'
                <ns:service
                    id="App\Foo"
                    class="App\Bar"
                />
                XML,
            [
                20 => 'App\Foo',
                40 => 'App\Bar',
            ],
        ];

        yield 'CDATA section' => [
            <<<'XML'
                <a><![CDATA[App\Foo &amp; <b c="App\Bar">]]>App\Baz</a>
                XML,
            [
                12 => 'App\Foo &amp; <b c="App\Bar">',
                44 => 'App\Baz',
            ],
        ];

        yield 'unterminated CDATA section' => [
            <<<'XML'
                <![CDATA[App\Foo
                XML,
            [
                9 => 'App\Foo',
            ],
        ];

        yield 'comments' => [
            <<<'XML'
                <!-- App\Comment <a b="App\Comment"/> --><a b="App\Foo"/><!--App\Comment-->
                XML,
            [
                47 => 'App\Foo',
            ],
        ];

        yield 'unterminated comment' => [
            <<<'XML'
                <a b="App\Foo"/><!-- App\Comment
                XML,
            [
                6 => 'App\Foo',
            ],
        ];

        yield 'processing instructions' => [
            <<<'XML'
                <?xml version="1.0"?><?pi App\Instruction="x" ?>App\Foo
                XML,
            [
                48 => 'App\Foo',
            ],
        ];

        yield 'doctype with an internal subset' => [
            <<<'XML'
                <!DOCTYPE a [<!ENTITY b "App\Entity">]><a b="App\Foo"/>
                XML,
            [
                45 => 'App\Foo',
            ],
        ];

        yield 'malformed tags' => [
            <<<'XML'
                < App\Foo <a b="App\Bar" c="App\Baz
                XML,
            [
                0 => '<',
                1 => ' App\Foo ',
                16 => 'App\Bar',
                27 => '"App\Baz',
            ],
        ];

        yield 'byte order mark' => [
            "\u{FEFF}App\\Foo",
            [
                0 => "\u{FEFF}App\\Foo",
            ],
        ];

        yield 'empty file' => [
            <<<'XML'

                XML,
            [],
        ];
    }
}
