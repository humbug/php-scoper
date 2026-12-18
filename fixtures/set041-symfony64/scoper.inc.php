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

use Isolated\Symfony\Component\Finder\Finder;

$symfonyPhpServicesPatcher = (require __DIR__.'/../../res/create-symfony-php-services-patcher.php')(__DIR__.'/config/services.php');

return [
    'exclude-classes' => [
        'Composer\Autoload\ClassLoader',
    ],
    'exclude-constants' => [
        // Symfony global constants
        '/^SYMFONY\_[\p{L}_]+$/',
    ],
    'patchers' => [$symfonyPhpServicesPatcher],
];
