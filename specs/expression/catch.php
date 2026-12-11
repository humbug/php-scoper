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
        title: 'Catch expressions',
    ),

    'Catch an internal class in the global scope' => <<<'PHP'
        <?php

        try {
            echo "foo";
        } catch (Throwable $t) {
        }
        ----
        <?php

        namespace Humbug;

        try {
            echo "foo";
        } catch (\Throwable $t) {
        }

        PHP,

    'Catch a FQ internal class in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        try {
            echo "foo";
        } catch (\Throwable $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        try {
            echo "foo";
        } catch (\Throwable $t) {
        }

        PHP,

    'Catch a global class in the global scope' => <<<'PHP'
        <?php

        try {
            echo "foo";
        } catch (FooException $t) {
        }
        ----
        <?php

        namespace Humbug;

        try {
            echo "foo";
        } catch (FooException $t) {
        }

        PHP,

    'Catch an exposed global class in the global scope' => SpecWithConfig::create(
        exposeClasses: ['FooException'],
        spec: <<<'PHP'
            <?php

            try {
                echo "foo";
            } catch (FooException $t) {
            }
            ----
            <?php

            namespace Humbug;

            try {
                echo "foo";
            } catch (\Humbug\FooException $t) {
            }

            PHP,
    ),

    'Catch a global class with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: ['/^$/'],
        spec: <<<'PHP'
            <?php

            try {
                echo "foo";
            } catch (FooException $t) {
            }
            ----
            <?php

            namespace {
                try {
                    echo "foo";
                } catch (\FooException $t) {
                }
            }

            PHP,
    ),

    'Catch a namespaced class in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        try {
            echo "foo";
        } catch (FooException $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        try {
            echo "foo";
        } catch (FooException $t) {
        }

        PHP,

    'Catch an exposed namespaced class in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Acme\FooException'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            try {
                echo "foo";
            } catch (FooException $t) {
            }
            ----
            <?php

            namespace Humbug\Acme;

            try {
                echo "foo";
            } catch (FooException $t) {
            }

            PHP,
    ),

    // A class of an excluded namespace is made fully qualified, also when it is relative to the current namespace.
    // This is intended: `\Acme\FooException` is the same class as `FooException`, only more verbose.
    'Catch a class of an excluded namespace in a namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            try {
                echo "foo";
            } catch (FooException $t) {
            }
            ----
            <?php

            namespace Acme;

            try {
                echo "foo";
            } catch (\Acme\FooException $t) {
            }

            PHP,
    ),

    'Catch a namespaced class imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\FooException;

        try {
            echo "foo";
        } catch (FooException $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\FooException;

        try {
            echo "foo";
        } catch (FooException $t) {
        }

        PHP,

    'Catch several classes' => <<<'PHP'
        <?php

        namespace Acme;

        use X\FooException;

        try {
            echo "foo";
        } catch (FooException | \Throwable $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\FooException;

        try {
            echo "foo";
        } catch (FooException | \Throwable $t) {
        }

        PHP,

    'Catch special keywords' => <<<'PHP'
        <?php

        namespace Acme;

        try {
            echo "foo";
        } catch (self | parent $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        try {
            echo "foo";
        } catch (self | parent $t) {
        }

        PHP,

    'Catch a FQ namespaced class in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        try {
            echo "foo";
        } catch (\X\FooException $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        try {
            echo "foo";
        } catch (\Humbug\X\FooException $t) {
        }

        PHP,

    'Catch an internal class imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use Throwable;

        try {
            echo "foo";
        } catch (Throwable $t) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        use Throwable;

        try {
            echo "foo";
        } catch (Throwable $t) {
        }

        PHP,

    'Catch without a variable' => <<<'PHP'
        <?php

        namespace Acme;

        try {
            echo "foo";
        } catch (FooException) {
        }
        ----
        <?php

        namespace Humbug\Acme;

        try {
            echo "foo";
        } catch (FooException) {
        }

        PHP,
];
