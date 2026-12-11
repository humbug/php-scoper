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

namespace Humbug\PhpScoper\Bridge\Laravel;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(QuotedName::class)]
final class QuotedNameTest extends TestCase
{
    #[DataProvider('nameProvider')]
    public function test_it_prefixes_a_name_with_the_escaping_of_its_string_literal(
        string $name,
        string $prefix,
        Quoting $quoting,
        bool $fullyQualify,
        string $expected,
    ): void {
        $actual = QuotedName::prefix($name, $prefix, $quoting, $fullyQualify);

        self::assertSame($expected, $actual);
    }

    public static function nameProvider(): iterable
    {
        yield 'fully-qualified name' => [
            'name' => '\Illuminate\Support\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::SingleQuoted,
            'fullyQualify' => true,
            'expected' => '\Humbug\Illuminate\Support\Arr',
        ];

        yield 'relative name to make fully qualified' => [
            'name' => 'Illuminate\Support\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::SingleQuoted,
            'fullyQualify' => true,
            'expected' => '\Humbug\Illuminate\Support\Arr',
        ];

        yield 'relative name to keep relative' => [
            'name' => 'Illuminate\Support\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::SingleQuoted,
            'fullyQualify' => false,
            'expected' => 'Humbug\Illuminate\Support\Arr',
        ];

        yield 'escaped separators' => [
            'name' => '\\\Illuminate\\\Support\\\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\\\Humbug\\\Illuminate\\\Support\\\Arr',
        ];

        yield 'relative name with escaped separators to make fully qualified' => [
            'name' => 'Illuminate\\\Support\\\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\\\Humbug\\\Illuminate\\\Support\\\Arr',
        ];

        yield 'leading separator not escaped, the other ones escaped' => [
            'name' => '\Illuminate\\\Contracts\\\Auth\\\Access\\\Gate',
            'prefix' => 'Humbug',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\Humbug\\\Illuminate\\\Contracts\\\Auth\\\Access\\\Gate',
        ];

        yield 'prefix with several namespaces' => [
            'name' => '\Illuminate\Support\Arr',
            'prefix' => 'Humbug\Scoped',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\Humbug\Scoped\Illuminate\Support\Arr',
        ];

        yield 'prefix forming escape sequences in an interpolated string' => [
            'name' => '\Illuminate\Support\Arr',
            'prefix' => 'vendor\next',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\\\vendor\\\next\Illuminate\Support\Arr',
        ];

        yield 'prefix forming escape sequences in a single-quoted string' => [
            'name' => '\Illuminate\Support\Arr',
            'prefix' => 'vendor\next',
            'quoting' => Quoting::SingleQuoted,
            'fullyQualify' => true,
            'expected' => '\vendor\next\Illuminate\Support\Arr',
        ];

        yield 'prefix forming escape sequences in a nowdoc' => [
            'name' => 'Illuminate\Support\Arr',
            'prefix' => 'vendor\next',
            'quoting' => Quoting::Raw,
            'fullyQualify' => true,
            'expected' => '\vendor\next\Illuminate\Support\Arr',
        ];

        yield 'name forming an escape sequence once made fully qualified in an interpolated string' => [
            'name' => 'vendor\Arr',
            'prefix' => 'Humbug',
            'quoting' => Quoting::Interpolated,
            'fullyQualify' => true,
            'expected' => '\Humbug\\\vendor\Arr',
        ];
    }

    #[DataProvider('writtenNameProvider')]
    public function test_it_resolves_a_name_written_in_a_string_literal(
        string $name,
        string $expected,
    ): void {
        $actual = QuotedName::resolve($name);

        self::assertSame($expected, $actual);
    }

    public static function writtenNameProvider(): iterable
    {
        yield 'relative name' => [
            'name' => 'Illuminate\Support\Arr',
            'expected' => 'Illuminate\Support\Arr',
        ];

        yield 'fully-qualified name' => [
            'name' => '\Illuminate\Support\Arr',
            'expected' => 'Illuminate\Support\Arr',
        ];

        yield 'escaped separators' => [
            'name' => '\\\Illuminate\\\Support\\\Arr',
            'expected' => 'Illuminate\Support\Arr',
        ];
    }
}
