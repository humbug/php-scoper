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
use function array_map;
use function range;
use function str_repeat;
use function strlen;

/**
 * @internal
 */
#[CoversClass(TextView::class)]
final class TextViewTest extends TestCase
{
    private const ENTITY_PATTERN = '/(&[a-z]+;)/';
    private const BACKSLASH_PATTERN = '/(\\\.)/';

    /**
     * @param list<int> $expectedOffsets
     */
    #[DataProvider('viewProvider')]
    public function test_it_maps_its_value_to_the_file(
        TextView $view,
        string $expectedValue,
        array $expectedOffsets,
        string $expectedBackslash,
    ): void {
        $actualOffsets = '' === $view->value
            ? []
            : array_map($view->getOffset(...), range(0, strlen($view->value) - 1));

        self::assertSame($expectedValue, $view->value);
        self::assertSame($expectedOffsets, $actualOffsets);
        self::assertSame($expectedBackslash, $view->encode('\\'));
    }

    public static function viewProvider(): iterable
    {
        yield 'piece of a file' => [
            TextView::create('a: Foo', 3, 6),
            'Foo',
            [3, 4, 5],
            '\\',
        ];

        yield 'empty piece of a file' => [
            TextView::create('a: Foo', 3, 3),
            '',
            [],
            '\\',
        ];

        yield 'slice' => [
            TextView::create('a: Foo', 3, 6)->slice(1, 3),
            'oo',
            [4, 5],
            '\\',
        ];

        yield 'decoded without an escape sequence' => [
            TextView::create('a: Foo', 3, 6)->decode(self::ENTITY_PATTERN, static fn () => '&'),
            'Foo',
            [3, 4, 5],
            '\\',
        ];

        yield 'decoded with escape sequences' => [
            TextView::create('a: &lt;b&gt;', 3, 12)->decode(
                self::ENTITY_PATTERN,
                static fn (string $escape) => '&lt;' === $escape ? '<' : '>',
            ),
            '<b>',
            [3, 7, 8],
            '\\',
        ];

        yield 'decoded to a multibyte character' => [
            TextView::create('a&e;b', 0, 5)->decode(self::ENTITY_PATTERN, static fn () => 'é'),
            'aéb',
            [0, 1, 2, 4],
            '\\',
        ];

        yield 'decoded to nothing' => [
            TextView::create('a&e;b', 0, 5)->decode(self::ENTITY_PATTERN, static fn () => ''),
            'ab',
            [0, 4],
            '\\',
        ];

        yield 'decoded with escaped backslashes' => [
            TextView::create('"A\\\B"', 1, 5)->decode(
                self::BACKSLASH_PATTERN,
                static fn (string $escape) => $escape[1],
                2,
            ),
            'A\B',
            [1, 2, 4],
            '\\\\',
        ];

        yield 'slice of a decoded text' => [
            TextView::create('a: &lt;b&gt; &amp;c', 3, 19)
                ->decode(
                    self::ENTITY_PATTERN,
                    static fn (string $escape) => match ($escape) {
                        '&lt;' => '<',
                        '&gt;' => '>',
                        default => '&',
                    },
                )
                ->slice(1, 6),
            'b> &c',
            [7, 8, 12, 13, 18],
            '\\',
        ];

        yield 'slice decoded twice' => [
            TextView::create('"A'.str_repeat('\\', 4).'B"', 1, 7)
                ->decode(self::BACKSLASH_PATTERN, static fn (string $escape) => $escape[1], 2)
                ->slice(1, 4)
                ->decode(self::BACKSLASH_PATTERN, static fn (string $escape) => $escape[1], 2),
            '\B',
            [2, 6],
            str_repeat('\\', 4),
        ];
    }
}
