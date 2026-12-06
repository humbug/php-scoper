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

namespace Humbug\PhpScoper\PhpParser;

use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(NamePrefix::class)]
final class NamePrefixTest extends TestCase
{
    #[DataProvider('nameProvider')]
    public function test_it_tells_whether_a_name_is_prefixed(
        Name|string|null $name,
        string $prefix,
        bool $expected,
    ): void {
        $actual = NamePrefix::isPrefixed($name, $prefix);

        self::assertSame($expected, $actual);
    }

    public static function nameProvider(): iterable
    {
        yield 'one-segment prefix; prefixed name' => [
            'Humbug\Foo',
            'Humbug',
            true,
        ];

        yield 'one-segment prefix; name that only starts with the prefix as a string' => [
            'HumbugFoo',
            'Humbug',
            false,
        ];

        yield 'one-segment prefix; name equal to the prefix' => [
            'Humbug',
            'Humbug',
            true,
        ];

        // TODO: should be considered prefixed: https://github.com/humbug/php-scoper/issues/1098
        yield 'multi-segment prefix; prefixed name' => [
            'Humbug\Scoped\Foo',
            'Humbug\Scoped',
            false,
        ];

        yield 'multi-segment prefix; name that starts with the first prefix segment only' => [
            'Humbug\Foo',
            'Humbug\Scoped',
            false,
        ];

        yield 'multi-segment prefix; name that only starts with the prefix as a string' => [
            'Humbug\ScopedFoo',
            'Humbug\Scoped',
            false,
        ];

        // TODO: should be considered prefixed: https://github.com/humbug/php-scoper/issues/1098
        yield 'multi-segment prefix; name equal to the prefix' => [
            'Humbug\Scoped',
            'Humbug\Scoped',
            false,
        ];

        yield 'multi-segment prefix; name shorter than the prefix' => [
            'Humbug',
            'Humbug\Scoped',
            false,
        ];

        yield 'multi-segment prefix; name containing the prefix after its first segment' => [
            'Foo\Humbug\Scoped\Bar',
            'Humbug\Scoped',
            false,
        ];

        // TODO: should be considered prefixed: https://github.com/humbug/php-scoper/issues/1098
        yield 'multi-segment prefix; prefixed name with a leading backslash' => [
            '\Humbug\Scoped\Foo',
            'Humbug\Scoped',
            false,
        ];

        // TODO: should be considered prefixed: https://github.com/humbug/php-scoper/issues/1098
        yield 'multi-segment prefix; prefixed name node' => [
            new Name('Humbug\Scoped\Foo'),
            'Humbug\Scoped',
            false,
        ];

        // TODO: should be considered prefixed: https://github.com/humbug/php-scoper/issues/1098
        yield 'multi-segment prefix; prefixed fully qualified name node' => [
            new FullyQualified('Humbug\Scoped\Foo'),
            'Humbug\Scoped',
            false,
        ];

        yield 'multi-segment prefix; name node that is not prefixed' => [
            new Name('Humbug\Foo'),
            'Humbug\Scoped',
            false,
        ];

        yield 'no name (global namespace)' => [
            null,
            'Humbug\Scoped',
            false,
        ];
    }
}
