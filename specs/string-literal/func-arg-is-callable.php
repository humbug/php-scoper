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
        title: 'String literal used as an is_callable() argument',
    ),

    'Global and namespaced functions and array callables of global, already prefixed and internal classes' => <<<'PHP'
        <?php

        is_callable('sodiumCompatAutoloader');
        is_callable('Sodium\compatAutoloader');
        is_callable(['Swift', 'autoload']);
        is_callable(['\Swift', 'autoload']);
        is_callable(['Humbug\\Swift', 'autoload']);
        is_callable(['\\Humbug\\Swift', 'autoload']);
        is_callable(['\\Humbug\\Swift', 'autoload']);
        is_callable(['DateTime', 'autoload']);
        is_callable(['\\DateTime', 'autoload']);

        ----
        <?php

        namespace Humbug;

        \is_callable('Humbug\sodiumCompatAutoloader');
        \is_callable('Humbug\Sodium\compatAutoloader');
        \is_callable(['Humbug\Swift', 'autoload']);
        \is_callable(['Humbug\Swift', 'autoload']);
        \is_callable(['Humbug\\Swift', 'autoload']);
        \is_callable(['Humbug\Swift', 'autoload']);
        \is_callable(['Humbug\Swift', 'autoload']);
        \is_callable(['DateTime', 'autoload']);
        \is_callable(['\\DateTime', 'autoload']);

        PHP,

    'Array callable of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Yaml', 'Swift'],
        spec: <<<'PHP'
            <?php

            is_callable(['Swift', 'autoload']);
            is_callable(['Humbug\\Swift', 'autoload']);
            is_callable(['\\Humbug\\Swift', 'autoload']);
            is_callable(['DateTime', 'autoload']);

            ----
            <?php

            namespace Humbug;

            \is_callable(['Humbug\Swift', 'autoload']);
            \is_callable(['Humbug\\Swift', 'autoload']);
            \is_callable(['Humbug\Swift', 'autoload']);
            \is_callable(['DateTime', 'autoload']);

            PHP,
    ),

    'Exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['sodiumCompatAutoloader'],
        spec: <<<'PHP'
            <?php

            is_callable('sodiumCompatAutoloader');

            ----
            <?php

            namespace Humbug;

            \is_callable('Humbug\sodiumCompatAutoloader');

            PHP,
    ),

    'Array callables of global, already prefixed and internal classes with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Symfony\Component\Yaml',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            is_callable(['Swift', 'autoload']);
            is_callable(['Humbug\\Swift', 'autoload']);
            is_callable(['\\Humbug\\Swift', 'autoload']);
            is_callable(['DateTime', 'autoload']);

            ----
            <?php

            namespace {
                \is_callable(['Swift', 'autoload']);
                \is_callable(['Humbug\\Swift', 'autoload']);
                \is_callable(['Humbug\Swift', 'autoload']);
                \is_callable(['DateTime', 'autoload']);
            }

            PHP,
    ),

    'Function of an excluded namespace with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Sodium',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            is_callable('Sodium\CompatAutoloader');

            ----
            <?php

            namespace {
                \is_callable('Sodium\CompatAutoloader');
            }

            PHP,
    ),

    'Array callables of global, already prefixed and internal classes with the global functions not exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        spec: <<<'PHP'
            <?php

            is_callable(['Swift', 'autoload']);
            is_callable(['Humbug\\Swift', 'autoload']);
            is_callable(['\\Humbug\\Swift', 'autoload']);
            is_callable(['DateTime', 'autoload']);

            ----
            <?php

            namespace Humbug;

            \is_callable(['Humbug\Swift', 'autoload']);
            \is_callable(['Humbug\\Swift', 'autoload']);
            \is_callable(['Humbug\Swift', 'autoload']);
            \is_callable(['DateTime', 'autoload']);

            PHP,
    ),

    'Class name formed by concatenated strings' => <<<'PHP'
        <?php

        is_callable(['Swift'.'', 'autoload']);

        ----
        <?php

        namespace Humbug;

        \is_callable(['Swift'.'', 'autoload']);

        PHP,

    'Array callables of FQ global, already prefixed and internal classes resolved with ::class' => <<<'PHP'
        <?php

        namespace Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace {
            is_callable([\Swift::class, 'autoload']);
            is_callable([\Humbug\Swift::class, 'autoload']);
            is_callable([\DateTime::class, 'autoload']);
        }
        ----
        <?php

        namespace Humbug\Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace Humbug {
            \is_callable([\Humbug\Swift::class, 'autoload']);
            \is_callable([\Humbug\Swift::class, 'autoload']);
            \is_callable([\DateTime::class, 'autoload']);
        }

        PHP,

    'Array callables of an exposed namespaced class resolved with ::class' => SpecWithConfig::create(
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
                is_callable([Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                is_callable([\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                is_callable([Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                is_callable([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
            }
            ----
            <?php

            namespace Humbug\Symfony\Component\Yaml {
                class Ya_1 {}
                \class_alias('Humbug\Symfony\Component\Yaml\Ya_1', 'Symfony\Component\Yaml\Ya_1', \false);
            }

            namespace Humbug {
                \is_callable([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                \is_callable([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                \is_callable([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
                \is_callable([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload']);
            }

            PHP,
    ),

    'Function and array callable in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        is_callable('loader');
        is_callable(['Swift', 'autoload']);
        is_callable(['Acme\Swift', 'autoload']);
        is_callable(['DateTime', 'autoload']);

        ----
        <?php

        namespace Humbug\Acme;

        is_callable('Humbug\loader');
        is_callable(['Humbug\Swift', 'autoload']);
        is_callable(['Humbug\Acme\Swift', 'autoload']);
        is_callable(['DateTime', 'autoload']);

        PHP,

    // TODO: only the array values form the callable: the key `'x'` should not be prefixed.
    'Array callable with string keys' => <<<'PHP'
        <?php

        is_callable(['x' => 'Swift', 'y' => 'autoload']);
        ----
        <?php

        namespace Humbug;

        \is_callable(['Humbug\x' => 'Humbug\Swift', 'y' => 'autoload']);

        PHP,

    'Array callable of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Symfony\Component\Yaml'],
        spec: <<<'PHP'
            <?php

            is_callable(['Symfony\\Component\\Yaml\\Yaml', 'autoload']);
            is_callable(['\\Symfony\\Component\\Yaml\\Yaml', 'autoload']);
            is_callable(['Humbug\\Symfony\\Component\\Yaml\\Yaml', 'autoload']);
            ----
            <?php

            namespace Humbug;

            \is_callable(['Symfony\\Component\\Yaml\\Yaml', 'autoload']);
            \is_callable(['\\Symfony\\Component\\Yaml\\Yaml', 'autoload']);
            \is_callable(['Humbug\\Symfony\\Component\\Yaml\\Yaml', 'autoload']);

            PHP,
    ),

    'Namespaced internal function and static method' => <<<'PHP'
        <?php

        is_callable('Dom\\import_simplexml');
        is_callable('Random\\Randomizer::getInt');

        is_callable('Acme\\Foo::bar');

        ----
        <?php

        namespace Humbug;

        \is_callable('Dom\\import_simplexml');
        \is_callable('Random\\Randomizer::getInt');
        \is_callable('Humbug\Acme\Foo::bar');

        PHP,

    'Array callable passed to a function called with a different case' => <<<'PHP'
        <?php

        is_callable(['Swift', 'autoload']);
        Is_Callable(['Swift', 'autoload']);
        ----
        <?php

        namespace Humbug;

        \is_callable(['Humbug\Swift', 'autoload']);
        \Is_Callable(['Humbug\Swift', 'autoload']);

        PHP,
];
