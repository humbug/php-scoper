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

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\PhpParser\Traverser\TraverserFactory;
use Humbug\PhpScoper\Scoper\NullScoper;
use Humbug\PhpScoper\Scoper\PhpScoper;
use Humbug\PhpScoper\Symbol\SymbolRecorder;

require __DIR__.'/../vendor/autoload.php';

[, $corpusPath] = $argv;

/** @var array<string, string> $corpus */
$corpus = unserialize(
    file_get_contents($corpusPath),
    ['allowed_classes' => false],
);

$container = new Container();

$parser = $container->getParserFactory()->createParser();
$symbolReflector = $container
    ->getConfigurationSymbolReflectorFactory()
    ->create(SymbolsConfiguration::create());
$traverserFactory = new TraverserFactory(
    $symbolReflector,
    'Benchmark',
    new SymbolRecorder(),
    cloneStatements: true,
);
$phpScoper = new PhpScoper(
    $parser,
    new NullScoper(),
    $traverserFactory,
    $container->getPrinterFactory()->createPrinter(),
);

foreach ($corpus as $filePath => $contents) {
    $traverserFactory
        ->create($phpScoper, $filePath)
        ->traverse($parser->parse($contents) ?? []);
}
