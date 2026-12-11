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

use Humbug\PhpScoper\Container;
use PhpParser\Error as PhpParserError;

require __DIR__.'/../vendor/autoload.php';

[, $sourceDir, $corpusPath] = $argv;

$parser = (new Container())->getParserFactory()->createParser();

$filePaths = (static function () use ($sourceDir) {
    $filePaths = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $fileInfo) {
        /** @var SplFileInfo $fileInfo */
        if ('php' === $fileInfo->getExtension()) {
            $filePaths[] = $fileInfo->getPathname();
        }
    }

    sort($filePaths);

    return $filePaths;
})();

$corpus = (static function () use ($filePaths, $parser) {
    $corpus = [];

    foreach ($filePaths as $filePath) {
        $contents = file_get_contents($filePath);

        try {
            $parser->parse($contents);
        } catch (PhpParserError) {
            continue;
        }

        $corpus[$filePath] = $contents;
    }

    return $corpus;
})();

if (!is_dir(dirname($corpusPath))) {
    mkdir(dirname($corpusPath), recursive: true);
}

file_put_contents($corpusPath, serialize($corpus));
