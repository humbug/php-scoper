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
        title: 'Exclusion taking precedence over exposure',
    ),

    'Namespace both excluded and exposed' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme {
                class X {}
            }

            namespace {
                new \Acme\X();
            }

            ----
            <?php

            namespace Acme {
                class X {}
            }

            namespace Humbug {
                new \Acme\X();
            }

            PHP,
    ),

    'Class both excluded and exposed' => SpecWithConfig::create(
        excludeClasses: [
            'Acme\X',
        ],
        exposeClasses: [
            'Acme\X',
        ],
        expectedRecordedClasses: [
            ['Acme\X', 'Humbug\Acme\X'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme {
                class X {}
            }

            namespace {
                new \Acme\X();
            }

            ----
            <?php

            namespace Humbug\Acme {
                class X {}
                \class_alias('Humbug\Acme\X', 'Acme\X', \false);
            }

            namespace Humbug {
                new \Acme\X();
            }

            PHP,
    ),
];
