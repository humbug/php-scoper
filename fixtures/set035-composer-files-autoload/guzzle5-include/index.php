<?php declare(strict_types=1);

use Composer\InstalledVersions;

require file_exists(__DIR__ . '/vendor/scoper-autoload.php')
    ? __DIR__ . '/vendor/scoper-autoload.php'
    : __DIR__ . '/vendor/autoload.php';

// Nothing to do: this file is purely here to autoload the scoped code.
// This should trigger the auto-loading of guzzlehttp/guzzle/src/functions_include.php
// which declares describe_type() – which is scoped.

// Ensure the functions declared by the autoloaded Composer files are the
// scoped ones. If the scoped `react/promise` file was not autoloaded, for
// example because an unscoped one with the same hash was autoloaded first,
// this function is not declared.
\React\Promise\resolve(null);

echo InstalledVersions::getVersion('guzzlehttp/guzzle') . PHP_EOL;
echo "Guzzle5 loaded." . PHP_EOL;
