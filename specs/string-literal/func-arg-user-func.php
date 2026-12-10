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
        title: 'String literal used as a function argument of a user-defined function',
    ),

    'Class-like and global strings' => <<<'PHP'
        <?php

        foo('Symfony\\Component\\Yaml\\Ya_1');
        foo('\\Symfony\\Component\\Yaml\\Ya_1');
        foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
        foo('\\Humbug\\Symfony\\Component\\Yaml\\Ya_1');

        foo('DateTime');
        foo('\\DateTime');
        foo('Swift');
        foo('\\Swift');

        foo(['DateTime', 'autoload']);
        foo(['\\DateTime', 'autoload']);
        foo(['Swift', 'autoload']);
        foo(['\\Swift', 'autoload']);

        ----
        <?php

        namespace Humbug;

        foo('Humbug\Symfony\Component\Yaml\Ya_1');
        foo('Humbug\Symfony\Component\Yaml\Ya_1');
        foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
        foo('Humbug\Symfony\Component\Yaml\Ya_1');
        foo('DateTime');
        foo('\\DateTime');
        foo('Swift');
        foo('\\Swift');
        foo(['DateTime', 'autoload']);
        foo(['\\DateTime', 'autoload']);
        foo(['Swift', 'autoload']);
        foo(['\\Swift', 'autoload']);

        PHP,

    'Exposed global class among namespaced and internal classes' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Yaml', 'Swift'],
        spec: <<<'PHP'
            <?php

            foo('Symfony\\Component\\Yaml\\Ya_1');
            foo('\\Symfony\\Component\\Yaml\\Ya_1');
            foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
            foo('\\Humbug\\Symfony\\Component\\Yaml\\Ya_1');

            foo('DateTime');
            foo('Swift');
            foo(['DateTime', 'autoload']);
            foo(['Swift', 'autoload']);

            ----
            <?php

            namespace Humbug;

            foo('Humbug\Symfony\Component\Yaml\Ya_1');
            foo('Humbug\Symfony\Component\Yaml\Ya_1');
            foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
            foo('Humbug\Symfony\Component\Yaml\Ya_1');
            foo('DateTime');
            foo('Swift');
            foo(['DateTime', 'autoload']);
            foo(['Swift', 'autoload']);

            PHP,
    ),

    'Global and internal classes with the global classes exposed' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        spec: <<<'PHP'
            <?php

            foo('DateTime');
            foo('Swift');
            foo(['DateTime', 'autoload']);
            foo(['Swift', 'autoload']);

            ----
            <?php

            namespace Humbug;

            foo('DateTime');
            foo('Swift');
            foo(['DateTime', 'autoload']);
            foo(['Swift', 'autoload']);

            PHP,
    ),

    'Classes of an excluded namespace with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Symfony\Component\Yaml',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            foo('Symfony\\Component\\Yaml\\Ya_1');
            foo('\\Symfony\\Component\\Yaml\\Ya_1');
            foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
            foo('\\Humbug\\Symfony\\Component\\Yaml\\Ya_1');

            foo('DateTime');
            foo('Swift');
            foo(['DateTime', 'autoload']);
            foo(['Swift', 'autoload']);

            ----
            <?php

            namespace {
                \foo('Symfony\\Component\\Yaml\\Ya_1');
                \foo('\\Symfony\\Component\\Yaml\\Ya_1');
                \foo('Humbug\\Symfony\\Component\\Yaml\\Ya_1');
                \foo('Humbug\Symfony\Component\Yaml\Ya_1');
                \foo('DateTime');
                \foo('Swift');
                \foo(['DateTime', 'autoload']);
                \foo(['Swift', 'autoload']);
            }

            PHP,
    ),

    'Class name formed by concatenated strings' => <<<'PHP'
        <?php

        foo('Symfony\\Component' . '\\Yaml\\Ya_1');
        foo('\\Symfony\\Component' . '\\Yaml\\Ya_1');

        foo('Swift'.'');

        ----
        <?php

        namespace Humbug;

        foo('Symfony\\Component' . '\\Yaml\\Ya_1');
        foo('\\Symfony\\Component' . '\\Yaml\\Ya_1');
        foo('Swift'.'');

        PHP,

    'Class names resolved with ::class and array callables' => <<<'PHP'
        <?php

        namespace Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace {
            foo(Symfony\Component\Yaml\Yaml::class);
            foo(\Symfony\Component\Yaml\Yaml::class);
            foo(Humbug\Symfony\Component\Yaml\Yaml::class);
            foo(\Humbug\Symfony\Component\Yaml\Yaml::class);

            foo(\DateTime::class);
            foo(\Swift::class);
            foo([\DateTime::class, 'autoload']);
            foo([\Swift::class, 'autoload']);
        }
        ----
        <?php

        namespace Humbug\Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace Humbug {
            foo(Symfony\Component\Yaml\Yaml::class);
            foo(\Humbug\Symfony\Component\Yaml\Yaml::class);
            foo(\Humbug\Symfony\Component\Yaml\Yaml::class);
            foo(\Humbug\Symfony\Component\Yaml\Yaml::class);

            foo(\DateTime::class);
            foo(\Humbug\Swift::class);
            foo([\DateTime::class, 'autoload']);
            foo([\Humbug\Swift::class, 'autoload']);
        }

        PHP,

    'Exposed namespaced class name resolved with ::class' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Ya_1'],
        expectedRecordedClasses: [
            ['Symfony\Component\Yaml\Ya_1', 'Humbug\Symfony\Component\Yaml\Ya_1'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Symfony\Component\Yaml {
                class Ya_1 {}
            }

            namespace {
                foo(Symfony\Component\Yaml\Ya_1::class);
                foo(\Symfony\Component\Yaml\Ya_1::class);
                foo(Humbug\Symfony\Component\Yaml\Ya_1::class);
                foo(\Humbug\Symfony\Component\Yaml\Ya_1::class);
            }
            ----
            <?php

            namespace Humbug\Symfony\Component\Yaml {
                class Ya_1 {}
                \class_alias('Humbug\Symfony\Component\Yaml\Ya_1', 'Symfony\Component\Yaml\Ya_1', \false);
            }

            namespace Humbug {
                foo(\Humbug\Symfony\Component\Yaml\Ya_1::class);
                foo(\Humbug\Symfony\Component\Yaml\Ya_1::class);
                foo(\Humbug\Symfony\Component\Yaml\Ya_1::class);
                foo(\Humbug\Symfony\Component\Yaml\Ya_1::class);
            }

            PHP,
    ),

    'Namespaced internal classes, functions, constants and enum cases as arguments of a user function, constant() and defined()' => <<<'PHP'
        <?php

        foo('PDO\\Mysql');
        foo('Dom\\import_simplexml');
        foo('Dom\\HTML_NO_DEFAULT_NS');
        foo('Random\\IntervalBoundary::ClosedOpen');
        constant('Dom\\HTML_NO_DEFAULT_NS');
        constant('Random\\IntervalBoundary::ClosedOpen');
        defined('Random\\IntervalBoundary::ClosedOpen');

        constant('Acme\\FOO');
        defined('Acme\\Foo::BAR');

        ----
        <?php

        namespace Humbug;

        foo('PDO\\Mysql');
        foo('Dom\\import_simplexml');
        foo('Dom\\HTML_NO_DEFAULT_NS');
        foo('Random\\IntervalBoundary::ClosedOpen');
        \constant('Dom\\HTML_NO_DEFAULT_NS');
        \constant('Random\\IntervalBoundary::ClosedOpen');
        \defined('Random\\IntervalBoundary::ClosedOpen');
        \constant('Humbug\Acme\FOO');
        \defined('Humbug\Acme\Foo::BAR');

        PHP,

    'Namespaced class as named argument in a namespace' => <<<'PHP'
        <?php

        namespace App;

        foo(x: 'Acme\Foo');

        ----
        <?php

        namespace Humbug\App;

        foo(x: 'Humbug\Acme\Foo');

        PHP,
];
