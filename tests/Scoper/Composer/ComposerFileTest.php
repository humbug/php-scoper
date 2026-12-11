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

namespace Humbug\PhpScoper\Scoper\Composer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use function Safe\json_decode;

/**
 * @internal
 */
#[CoversClass(ComposerFile::class)]
final class ComposerFileTest extends TestCase
{
    public function test_the_package_of_a_composer_json_is_the_file_itself(): void
    {
        $contents = self::decode(
            <<<'JSON'
                {
                    "name": "acme/foo"
                }
                JSON,
        );

        $file = new ComposerFile(
            ComposerFileType::ComposerJson,
            'composer.json',
            $contents,
        );

        self::assertSame([$contents], $file->getPackages());
    }

    public function test_the_packages_of_an_installed_json_are_its_entries(): void
    {
        $contents = self::decode(
            <<<'JSON'
                {
                    "packages": [
                        {
                            "name": "acme/foo"
                        },
                        {
                            "name": "acme/bar"
                        }
                    ],
                    "dev": true,
                    "dev-package-names": []
                }
                JSON,
        );

        $file = new ComposerFile(
            ComposerFileType::InstalledJson,
            'vendor/composer/installed.json',
            $contents,
        );

        self::assertSame($contents->packages, $file->getPackages());
        self::assertCount(2, $file->getPackages());
    }

    private static function decode(string $json): stdClass
    {
        $decodedJson = json_decode($json);
        self::assertInstanceOf(stdClass::class, $decodedJson);

        return $decodedJson;
    }
}
