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
        title: 'String literal used as an argument of call_user_func_array() or call_user_func()',
    ),

    'Internal, global and namespaced functions and array callables of global, already prefixed and internal classes' => <<<'PHP'
        <?php

        call_user_func_array('sprintf', []);
        call_user_func_array('sodiumCompatAutoloader', []);
        call_user_func_array('Sodium\compatAutoloader', []);
        call_user_func_array(['Swift', 'autoload'], []);
        call_user_func_array(['\Swift', 'autoload'], []);
        call_user_func_array(['Humbug\\Swift', 'autoload'], []);
        call_user_func_array(['\\Humbug\\Swift', 'autoload'], []);
        call_user_func_array(['\\Humbug\\Swift', 'autoload'], []);
        call_user_func_array(['DateTime', 'autoload'], []);
        call_user_func_array(['\\DateTime', 'autoload'], []);

        ----
        <?php

        namespace Humbug;

        \call_user_func_array('sprintf', []);
        \call_user_func_array('Humbug\sodiumCompatAutoloader', []);
        \call_user_func_array('Humbug\Sodium\compatAutoloader', []);
        \call_user_func_array(['Humbug\Swift', 'autoload'], []);
        \call_user_func_array(['Humbug\Swift', 'autoload'], []);
        \call_user_func_array(['Humbug\\Swift', 'autoload'], []);
        \call_user_func_array(['Humbug\Swift', 'autoload'], []);
        \call_user_func_array(['Humbug\Swift', 'autoload'], []);
        \call_user_func_array(['DateTime', 'autoload'], []);
        \call_user_func_array(['\\DateTime', 'autoload'], []);

        PHP,

    'Array callable of an exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Yaml', 'Swift'],
        spec: <<<'PHP'
            <?php

            call_user_func_array(['Swift', 'autoload'], []);
            call_user_func_array(['Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['\\Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['DateTime', 'autoload'], []);

            ----
            <?php

            namespace Humbug;

            \call_user_func_array(['Humbug\Swift', 'autoload'], []);
            \call_user_func_array(['Humbug\\Swift', 'autoload'], []);
            \call_user_func_array(['Humbug\Swift', 'autoload'], []);
            \call_user_func_array(['DateTime', 'autoload'], []);

            PHP,
    ),

    'Exposed global function' => SpecWithConfig::create(
        exposeFunctions: ['sodiumCompatAutoloader'],
        spec: <<<'PHP'
            <?php

            call_user_func_array('sodiumCompatAutoloader', []);

            ----
            <?php

            namespace Humbug;

            \call_user_func_array('Humbug\sodiumCompatAutoloader', []);

            PHP,
    ),

    'Array callables of global, already prefixed and internal classes with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Symfony\Component\Yaml',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            call_user_func_array(['Swift', 'autoload'], []);
            call_user_func_array(['Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['\\Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['DateTime', 'autoload'], []);

            ----
            <?php

            namespace {
                \call_user_func_array(['Swift', 'autoload'], []);
                \call_user_func_array(['Humbug\\Swift', 'autoload'], []);
                \call_user_func_array(['Humbug\Swift', 'autoload'], []);
                \call_user_func_array(['DateTime', 'autoload'], []);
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

            call_user_func_array('Sodium\CompatAutoloader', []);

            ----
            <?php

            namespace {
                \call_user_func_array('Sodium\CompatAutoloader', []);
            }

            PHP,
    ),

    'Array callables of global, already prefixed and internal classes with the global functions not exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        spec: <<<'PHP'
            <?php

            call_user_func_array(['Swift', 'autoload'], []);
            call_user_func_array(['Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['\\Humbug\\Swift', 'autoload'], []);
            call_user_func_array(['DateTime', 'autoload'], []);

            ----
            <?php

            namespace Humbug;

            \call_user_func_array(['Humbug\Swift', 'autoload'], []);
            \call_user_func_array(['Humbug\\Swift', 'autoload'], []);
            \call_user_func_array(['Humbug\Swift', 'autoload'], []);
            \call_user_func_array(['DateTime', 'autoload'], []);

            PHP,
    ),

    'Class name formed by concatenated strings' => <<<'PHP'
        <?php

        call_user_func_array(['Swift'.'', 'autoload'], []);

        ----
        <?php

        namespace Humbug;

        \call_user_func_array(['Swift'.'', 'autoload'], []);

        PHP,

    'Array callables of FQ global, already prefixed and internal classes resolved with ::class' => <<<'PHP'
        <?php

        namespace Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace {
            call_user_func_array([\Swift::class, 'autoload'], []);
            call_user_func_array([\Humbug\Swift::class, 'autoload'], []);
            call_user_func_array([\DateTime::class, 'autoload'], []);
        }
        ----
        <?php

        namespace Humbug\Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace Humbug {
            \call_user_func_array([\Humbug\Swift::class, 'autoload'], []);
            \call_user_func_array([\Humbug\Swift::class, 'autoload'], []);
            \call_user_func_array([\DateTime::class, 'autoload'], []);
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
                call_user_func_array([Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                call_user_func_array([\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                call_user_func_array([Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                call_user_func_array([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
            }
            ----
            <?php

            namespace Humbug\Symfony\Component\Yaml {
                class Ya_1 {}
                \class_alias('Humbug\Symfony\Component\Yaml\Ya_1', 'Symfony\Component\Yaml\Ya_1', \false);
            }

            namespace Humbug {
                \call_user_func_array([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                \call_user_func_array([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                \call_user_func_array([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
                \call_user_func_array([\Humbug\Symfony\Component\Yaml\Ya_1::class, 'autoload'], []);
            }

            PHP,
    ),

    'Namespaced internal function and static method' => <<<'PHP'
        <?php

        call_user_func('Dom\\import_simplexml', $x);
        call_user_func('Random\\Randomizer::getInt');

        call_user_func('Acme\\foo');

        ----
        <?php

        namespace Humbug;

        \call_user_func('Dom\\import_simplexml', $x);
        \call_user_func('Random\\Randomizer::getInt');
        \call_user_func('Humbug\Acme\foo');

        PHP,

    'Function and array callable in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        call_user_func_array('loader', []);
        call_user_func_array(['Swift', 'autoload'], []);
        call_user_func_array(['Acme\Swift', 'autoload'], []);
        call_user_func_array(['DateTime', 'autoload'], []);

        ----
        <?php

        namespace Humbug\Acme;

        call_user_func_array('Humbug\loader', []);
        call_user_func_array(['Humbug\Swift', 'autoload'], []);
        call_user_func_array(['Humbug\Acme\Swift', 'autoload'], []);
        call_user_func_array(['DateTime', 'autoload'], []);

        PHP,
    // TODO: the argument list holds values, not callables: `'Bar'` should not be prefixed.
    'Argument list of call_user_func_array()' => <<<'PHP'
        <?php

        call_user_func_array('foo', ['Bar']);
        ----
        <?php

        namespace Humbug;

        \call_user_func_array('Humbug\foo', ['Humbug\Bar']);

        PHP,

    'Array callable of a class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Symfony\Component\Yaml'],
        spec: <<<'PHP'
            <?php

            call_user_func_array(['Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);
            call_user_func_array(['\\Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);
            call_user_func_array(['Humbug\\Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);
            ----
            <?php

            namespace Humbug;

            \call_user_func_array(['Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);
            \call_user_func_array(['\\Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);
            \call_user_func_array(['Humbug\\Symfony\\Component\\Yaml\\Yaml', 'autoload'], []);

            PHP,
    ),
];
