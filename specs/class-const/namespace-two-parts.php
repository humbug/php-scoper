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
        title: 'Class constant fetch of a two-part class name in a namespace',
    ),

    'Class constant fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace X\PHPUnit {
            class Command {}
        }

        namespace X {
            PHPUnit\Command::MAIN_CONST;
        }
        ----
        <?php

        namespace Humbug\X\PHPUnit {
            class Command {}
        }

        namespace Humbug\X {
            PHPUnit\Command::MAIN_CONST;
        }

        PHP,

    'FQ class constant fetch of a namespaced class' => <<<'PHP'
        <?php

        namespace PHPUnit {
            class Command {}
        }

        namespace X {
            \PHPUnit\Command::MAIN_CONST;
        }
        ----
        <?php

        namespace Humbug\PHPUnit {
            class Command {}
        }

        namespace Humbug\X {
            \Humbug\PHPUnit\Command::MAIN_CONST;
        }

        PHP,

    'Class constant fetch of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['X\PHPUnit\Command'],
        expectedRecordedClasses: [
            ['X\PHPUnit\Command', 'Humbug\X\PHPUnit\Command'],
        ],
        spec: <<<'PHP'
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace X {
                PHPUnit\Command::MAIN_CONST;
            }
            ----
            <?php

            namespace Humbug\X\PHPUnit {
                class Command {}
                \class_alias('Humbug\X\PHPUnit\Command', 'X\PHPUnit\Command', \false);
            }

            namespace Humbug\X {
                PHPUnit\Command::MAIN_CONST;
            }

            PHP,
    ),

    'Class constant fetch of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['X\PHPUnit'],
        spec: <<<'PHP'
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace X {
                PHPUnit\Command::MAIN_CONST;
            }
            ----
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace Humbug\X {
                \X\PHPUnit\Command::MAIN_CONST;
            }

            PHP,
    ),

    'Class constant fetch of a class of a namespace excluded with a regex matching every namespace' => SpecWithConfig::create(
        excludeNamespaces: ['/^.*$/'],
        spec: <<<'PHP'
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace X {
                PHPUnit\Command::MAIN_CONST;
            }
            ----
            <?php

            namespace X\PHPUnit {
                class Command {}
            }

            namespace X {
                \X\PHPUnit\Command::MAIN_CONST;
            }

            PHP,
    ),

    'FQ class constant fetch of an exposed namespaced class' => SpecWithConfig::create(
        exposeClasses: ['PHPUnit\Command'],
        expectedRecordedClasses: [
            ['PHPUnit\Command', 'Humbug\PHPUnit\Command'],
        ],
        spec: <<<'PHP'
            <?php

            namespace PHPUnit {
                class Command {}
            }

            namespace X {
                \PHPUnit\Command::MAIN_CONST;
            }
            ----
            <?php

            namespace Humbug\PHPUnit {
                class Command {}
                \class_alias('Humbug\PHPUnit\Command', 'PHPUnit\Command', \false);
            }

            namespace Humbug\X {
                \Humbug\PHPUnit\Command::MAIN_CONST;
            }

            PHP,
    ),
];
