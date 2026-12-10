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

use Humbug\PhpScoper\SpecFramework\Config\Meta;
use Humbug\PhpScoper\SpecFramework\Config\SpecWithConfig;

return [
    'meta' => new Meta(
        title: 'Use statements of an internal function and an internal constant with the same name as a namespaced class',
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
    ),

    'Namespaced class with the same name as an internal function imported with a use statement' => SpecWithConfig::create(
        expectedRecordedFunctions: [],
        spec: <<<'PHP'
            <?php

            namespace PHPUnit\Framework;

            use function assert;

            abstract class TestCase extends Assert {
                function __construct() {
                    \assert();
                }
            }

            ----
            <?php

            namespace Humbug\PHPUnit\Framework;

            use function assert;

            abstract class TestCase extends Assert {
                function __construct() {
                    \assert();
                }
            }

            PHP,
    ),

    'Namespaced class with the same name as an internal constant imported with a use statement' => SpecWithConfig::create(
        expectedRecordedFunctions: [],
        spec: <<<'PHP'
            <?php

            namespace PHPUnit\Framework;

            use const SORT_NUMERIC;

            abstract class TestCase extends SORT_NUMERIC {
                function __construct() {
                    echo SORT_NUMERIC;
                }
            }

            ----
            <?php

            namespace Humbug\PHPUnit\Framework;

            use const SORT_NUMERIC;

            abstract class TestCase extends SORT_NUMERIC {
                function __construct() {
                    echo SORT_NUMERIC;
                }
            }

            PHP,
    ),
];
