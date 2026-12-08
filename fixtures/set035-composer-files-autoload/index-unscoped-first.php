<?php declare(strict_types=1);

namespace Acme;

use function error_reporting;
use const E_ALL;
use const E_DEPRECATED;
use const PHP_EOL;

error_reporting(E_ALL & ~E_DEPRECATED);

// Autoload the non-scoped code first. This autoloads the files of the
// non-scoped `react/promise`, whose Composer hash is identical to the scoped
// one since both are computed from the package name and the file path.
echo 'Autoload code.' . PHP_EOL;
require __DIR__ . '/guzzle5-include/vendor/autoload.php';

// Autoload the scoped code. The scoped `react/promise` files must be
// autoloaded despite a file with the same hash having been loaded already.
// See https://github.com/humbug/php-scoper/issues/1036.
echo 'Autoload Scoped code.' . PHP_EOL;
require __DIR__ . '/scoped-guzzle5-include/index.php';

// The non-scoped functions are still available.
\React\Promise\resolve(null);

echo 'Done.' . PHP_EOL;
