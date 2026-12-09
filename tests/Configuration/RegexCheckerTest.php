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

namespace Humbug\PhpScoper\Configuration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function error_clear_last;
use function error_get_last;
use const PHP_VERSION_ID;

/**
 * @internal
 */
#[CoversClass(RegexChecker::class)]
final class RegexCheckerTest extends TestCase
{
    private RegexChecker $regexChecker;

    protected function setUp(): void
    {
        $this->regexChecker = new RegexChecker();
    }

    #[DataProvider('regexLikeProvider')]
    public function test_it_can_tell_if_a_string_looks_like_a_regex(
        string $value,
        bool $expected,
    ): void {
        $actual = $this->regexChecker->isRegexLike($value);

        self::assertSame($expected, $actual);
    }

    public static function regexLikeProvider(): iterable
    {
        yield 'empty string' => [
            '',
            false,
        ];

        yield 'regular string' => [
            'foo',
            false,
        ];

        yield 'empty regex' => [
            '//',
            true,
        ];

        yield 'empty regex with flags' => [
            '//ui',
            true,
        ];

        yield 'two letters non-regex' => [
            '/~',
            false,
        ];

        yield 'regular regex' => [
            '/foo/',
            true,
        ];

        yield 'fake regex (0)' => [
            '/Foo/Bar/',
            false,
        ];

        // See https://github.com/humbug/php-scoper/issues/597
        yield 'fake regex (1)' => [
            '\Foo\A',
            false,
        ];

        // See https://github.com/humbug/php-scoper/issues/597
        yield 'fake regex (2)' => [
            'Bar\WB',
            false,
        ];

        // See https://github.com/humbug/php-scoper/issues/666
        yield 'fake regex (3)' => [
            '__',
            false,
        ];

        yield 'minimal fake regex' => [
            '////',
            false,
        ];

        yield 'regular regex with flags' => [
            '/foo/iu',
            true,
        ];

        yield 'regular regex with flags (1)' => [
            '~foo~iu',
            true,
        ];

        yield 'regular regex with flags (2)' => [
            '#foo#iu',
            true,
        ];

        yield 'regular regex with invalid flags' => [
            '/foo/NOPE',
            false,
        ];

        yield 'regular regex with a single invalid flag' => [
            '/foo/N',
            false,
        ];

        yield 'regular regex with the no auto-capture flag' => [
            '/foo/n',
            true,
        ];

        yield 'regular regex with the caseless restrict flag' => [
            '/foo/r',
            true,
        ];

        yield 'regex with an escaped delimiter' => [
            '/Foo\/Bar/',
            true,
        ];

        yield 'regex with an escaped backslash before the closing delimiter' => [
            '/Foo\\\/',
            true,
        ];

        yield 'fake regex with an escaped closing delimiter' => [
            '/Foo\/',
            false,
        ];

        yield 'regex with parentheses delimiters' => [
            '(Foo)i',
            true,
        ];

        yield 'regex with square bracket delimiters' => [
            '[Foo]',
            true,
        ];

        yield 'regex with curly brace delimiters' => [
            '{Foo}',
            true,
        ];

        yield 'regex with angle bracket delimiters' => [
            '<Foo>',
            true,
        ];

        yield 'regex with nested bracket delimiters' => [
            '{^a{2}$}',
            true,
        ];

        yield 'fake regex with an unclosed bracket delimiter' => [
            '{Foo{',
            false,
        ];

        yield 'fake regex with a closing bracket as the opening delimiter' => [
            '}Foo{',
            false,
        ];

        yield 'fake regex with a digit delimiter' => [
            '1Foo1',
            false,
        ];

        yield 'fake regex with a space delimiter' => [
            ' Foo ',
            false,
        ];

        yield 'fake regex with a tab delimiter' => [
            "\tFoo\t",
            false,
        ];

        yield 'fake regex with a multibyte delimiter' => [
            'éFooé',
            false,
        ];
    }

    #[DataProvider('regexProvider')]
    public function test_it_can_validate_that_a_string_is_a_valid_regex_or_not(
        string $regex,
        ?string $expected,
    ): void {
        error_clear_last();

        $actual = $this->regexChecker->validateRegex($regex);

        self::assertSame($expected, $actual);
        self::assertNull(error_get_last());
    }

    public static function regexProvider(): iterable
    {
        yield 'empty string' => [
            '',
            'Invalid regex: Empty regular expression',
        ];

        yield 'regular string' => [
            'foo',
            PHP_VERSION_ID >= 80400
                ? 'Invalid regex: Delimiter must not be alphanumeric, backslash, or NUL byte'
                : 'Invalid regex: Delimiter must not be alphanumeric, backslash, or NUL',
        ];

        yield 'empty regex' => [
            '//',
            null,
        ];

        yield 'valid regex' => [
            '/foo/',
            null,
        ];

        yield 'invalid regex flag' => [
            '/foo/$',
            'Invalid regex: Unknown modifier \'$\'',
        ];

        yield 'invalid regex pattern' => [
            '/foo(/',
            'Invalid regex: Compilation failed: missing closing parenthesis at offset 4',
        ];
    }
}
