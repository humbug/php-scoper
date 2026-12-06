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

namespace Humbug\PhpScoper\Symbol;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FunctionAliasSignature::class)]
#[CoversClass(FunctionAliasParameter::class)]
final class FunctionAliasSignatureTest extends TestCase
{
    #[DataProvider('provideSignatures')]
    public function test_it_can_be_compared_to_another_signature(
        FunctionAliasSignature $signature,
        FunctionAliasSignature $otherSignature,
        bool $expected,
    ): void {
        self::assertSame(
            [$expected, $expected],
            [
                $signature->equals($otherSignature),
                $otherSignature->equals($signature),
            ],
        );
    }

    public static function provideSignatures(): iterable
    {
        yield 'no parameter' => [
            new FunctionAliasSignature(),
            new FunctionAliasSignature(),
            true,
        ];

        yield 'same parameters' => [
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('a', defaultValue: '1'),
                    new FunctionAliasParameter('b', byReference: true),
                ],
            ),
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('a', defaultValue: '1'),
                    new FunctionAliasParameter('b', byReference: true),
                ],
            ),
            true,
        ];

        yield 'only one returns by reference' => [
            new FunctionAliasSignature(returnsByReference: true),
            new FunctionAliasSignature(returnsByReference: false),
            false,
        ];

        yield 'one more parameter' => [
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('a', byReference: true),
                ],
            ),
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('a', byReference: true),
                    new FunctionAliasParameter('b', byReference: true),
                ],
            ),
            false,
        ];

        yield 'same parameters in a different order' => [
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('a', byReference: true),
                    new FunctionAliasParameter('b', byReference: true),
                ],
            ),
            new FunctionAliasSignature(
                parameters: [
                    new FunctionAliasParameter('b', byReference: true),
                    new FunctionAliasParameter('a', byReference: true),
                ],
            ),
            false,
        ];

        yield 'parameter with a different name' => [
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true)],
            ),
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('b', byReference: true)],
            ),
            false,
        ];

        yield 'parameter by reference in only one' => [
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true)],
            ),
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: false)],
            ),
            false,
        ];

        yield 'parameter variadic in only one' => [
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true, variadic: true)],
            ),
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true, variadic: false)],
            ),
            false,
        ];

        yield 'parameter with a different default value' => [
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true, defaultValue: 'null')],
            ),
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true, defaultValue: '[]')],
            ),
            false,
        ];

        yield 'parameter with a default value in only one' => [
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true, defaultValue: 'null')],
            ),
            new FunctionAliasSignature(
                parameters: [new FunctionAliasParameter('a', byReference: true)],
            ),
            false,
        ];
    }
}
