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
        title: 'String literal assigned to a variable',
    ),

    'Global, internal and namespaced classes and an invalid class name' => <<<'PHP'
        <?php

        $x = 'Yaml';
        $x = '\\Yaml';
        $x = 'Closure';
        $x = '\\Closure';
        $x = 'Symfony\\Component\\Yaml\\Ya_1';
        $x = '\\Symfony\\Component\\Yaml\\Ya_1';
        $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
        $x = '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1';
        $x = '1\2';

        ----
        <?php

        namespace Humbug;

        $x = 'Yaml';
        $x = '\\Yaml';
        $x = 'Closure';
        $x = '\\Closure';
        $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
        $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
        $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
        $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
        $x = '1\2';

        PHP,

    'Namespaced internal classes' => <<<'PHP'
        <?php

        $x = 'Random\\Randomizer';
        $x = '\\Random\\Randomizer';
        $x = 'PDO\\Mysql';
        $x = '\\PDO\\Mysql';
        $x = 'Filter\\FilterFailedException';

        ----
        <?php

        namespace Humbug;

        $x = 'Random\\Randomizer';
        $x = '\\Random\\Randomizer';
        $x = 'PDO\\Mysql';
        $x = '\\PDO\\Mysql';
        $x = 'Filter\\FilterFailedException';

        PHP,

    'Namespaced internal functions and constants' => <<<'PHP'
        <?php

        $x = 'Dom\\import_simplexml';
        $x = '\\Dom\\import_simplexml';
        $x = 'DOM\\IMPORT_SIMPLEXML';
        $x = 'Dom\\HTML_NO_DEFAULT_NS';
        $x = '\\Dom\\HTML_NO_DEFAULT_NS';
        $x = 'DOM\\HTML_NO_DEFAULT_NS';
        $x = 'Dom\\html_no_default_ns';

        ----
        <?php

        namespace Humbug;

        $x = 'Dom\\import_simplexml';
        $x = '\\Dom\\import_simplexml';
        $x = 'DOM\\IMPORT_SIMPLEXML';
        $x = 'Dom\\HTML_NO_DEFAULT_NS';
        $x = '\\Dom\\HTML_NO_DEFAULT_NS';
        $x = 'DOM\\HTML_NO_DEFAULT_NS';
        $x = 'Humbug\Dom\html_no_default_ns';

        PHP,

    'Members of a namespaced internal class' => <<<'PHP'
        <?php

        $x = 'Random\\IntervalBoundary::ClosedOpen';
        $x = '\\Random\\IntervalBoundary::ClosedOpen';
        $x = 'PDO\\Mysql::ATTR_COMPRESS';
        $x = 'Random\\Randomizer::getInt';
        $x = 'random\\randomizer::getInt';

        $x = 'Acme\\Foo::BAR';

        ----
        <?php

        namespace Humbug;

        $x = 'Random\\IntervalBoundary::ClosedOpen';
        $x = '\\Random\\IntervalBoundary::ClosedOpen';
        $x = 'PDO\\Mysql::ATTR_COMPRESS';
        $x = 'Random\\Randomizer::getInt';
        $x = 'random\\randomizer::getInt';
        $x = 'Humbug\Acme\Foo::BAR';

        PHP,

    'Unknown symbols of a namespace of internal symbols' => <<<'PHP'
        <?php

        $x = 'Random\\NotAnInternalClass';
        $x = 'PDO\\NotAnInternalClass';
        $x = 'Dom\\not_an_internal_function';
        $x = 'Random\\NotAnInternalClass::FOO';

        ----
        <?php

        namespace Humbug;

        $x = 'Humbug\Random\NotAnInternalClass';
        $x = 'Humbug\PDO\NotAnInternalClass';
        $x = 'Humbug\Dom\not_an_internal_function';
        $x = 'Humbug\Random\NotAnInternalClass::FOO';

        PHP,

    'Excluded class, function and constant' => SpecWithConfig::create(
        excludeClasses: ['Acme\ExcludedClass', '/^Acme\\\Regex\\\.*$/'],
        excludeFunctions: ['Acme\excluded_function'],
        excludeConstants: ['Acme\EXCLUDED_CONSTANT'],
        spec: <<<'PHP'
            <?php

            $x = 'Acme\\ExcludedClass';
            $x = 'Acme\\Regex\\Bar';
            $x = 'Acme\\excluded_function';
            $x = 'Acme\\EXCLUDED_CONSTANT';
            $x = 'Acme\\ExcludedClass::BAR';

            $x = 'Acme\\Bar';

            ----
            <?php

            namespace Humbug;

            $x = 'Acme\\ExcludedClass';
            $x = 'Acme\\Regex\\Bar';
            $x = 'Acme\\excluded_function';
            $x = 'Acme\\EXCLUDED_CONSTANT';
            $x = 'Acme\\ExcludedClass::BAR';
            $x = 'Humbug\Acme\Bar';

            PHP,
    ),

    'Strings that are not class-like' => <<<'PHP'
        <?php

        $regex = '%if \(defined\(\$name = \'PhpParser\\\\\\\\Parser\\\\\\\\Tokens%';
        $shortcuts = preg_split('{(\|)-?}', ltrim($shortcut, '-'));

        ----
        <?php

        namespace Humbug;

        $regex = '%if \(defined\(\$name = \'PhpParser\\\\\\\\Parser\\\\\\\\Tokens%';
        $shortcuts = \preg_split('{(\|)-?}', \ltrim($shortcut, '-'));

        PHP,

    'Classes of the namespace of an exposed class' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Yaml'],
        spec: <<<'PHP'
            <?php

            $x = 'Symfony\\Component\\Yaml\\Ya_1l';
            $x = 'Symfony\\Component\\Yaml\\Ya_1';
            $x = '\\Symfony\\Component\\Yaml\\Ya_1';
            $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            $x = '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1';

            ----
            <?php

            namespace Humbug;

            $x = 'Humbug\Symfony\Component\Yaml\Ya_1l';
            $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
            $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
            $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            $x = 'Humbug\Symfony\Component\Yaml\Ya_1';

            PHP,
    ),

    'Classes of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Symfony\Component'],
        spec: <<<'PHP'
            <?php

            $x = 'Symfony\\Yaml';
            $x = 'Symfony\\Component\\Yaml\\Ya_1';
            $x = '\\Symfony\\Component\\Yaml\\Ya_1';
            $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            $x = '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1';

            ----
            <?php

            namespace Humbug;

            $x = 'Humbug\Symfony\Yaml';
            $x = 'Symfony\\Component\\Yaml\\Ya_1';
            $x = '\\Symfony\\Component\\Yaml\\Ya_1';
            $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            $x = 'Humbug\Symfony\Component\Yaml\Ya_1';

            PHP,
    ),

    'Class name formed by concatenated strings' => <<<'PHP'
        <?php

        $x = 'Symfony\\Component' . '\\Yaml\\Ya_1';
        $x = '\\Symfony\\Component' . '\\Yaml\\Ya_1';

        ----
        <?php

        namespace Humbug;

        $x = 'Symfony\\Component' . '\\Yaml\\Ya_1';
        $x = '\\Symfony\\Component' . '\\Yaml\\Ya_1';

        PHP,

    'Class name resolved with ::class' => <<<'PHP'
        <?php

        namespace Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace {
            $x = Symfony\Component\Yaml\Yaml::class;
            $x = \Symfony\Component\Yaml\Yaml::class;
            $x = Humbug\Symfony\Component\Yaml\Yaml::class;
            $x = \Humbug\Symfony\Component\Yaml\Yaml::class;
        }
        ----
        <?php

        namespace Humbug\Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace Humbug {
            $x = Symfony\Component\Yaml\Yaml::class;
            $x = \Humbug\Symfony\Component\Yaml\Yaml::class;
            $x = \Humbug\Symfony\Component\Yaml\Yaml::class;
            $x = \Humbug\Symfony\Component\Yaml\Yaml::class;
        }

        PHP,

    'Exposed class name resolved with ::class' => SpecWithConfig::create(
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
                $x = Symfony\Component\Yaml\Ya_1::class;
                $x = \Symfony\Component\Yaml\Ya_1::class;
                $x = Humbug\Symfony\Component\Yaml\Ya_1::class;
                $x = \Humbug\Symfony\Component\Yaml\Ya_1::class;
            }
            ----
            <?php

            namespace Humbug\Symfony\Component\Yaml {
                class Ya_1 {}
                \class_alias('Humbug\Symfony\Component\Yaml\Ya_1', 'Symfony\Component\Yaml\Ya_1', \false);
            }

            namespace Humbug {
                $x = \Humbug\Symfony\Component\Yaml\Ya_1::class;
                $x = \Humbug\Symfony\Component\Yaml\Ya_1::class;
                $x = \Humbug\Symfony\Component\Yaml\Ya_1::class;
                $x = \Humbug\Symfony\Component\Yaml\Ya_1::class;
            }

            PHP,
    ),

    'Class-like strings in a namespace' => <<<'PHP'
        <?php

        namespace App;

        $x = 'Foo';
        $x = '\\Foo';
        $x = 'Acme\\Foo';
        $x = '\\Acme\\Foo';
        $x = 'Humbug\\Acme\\Foo';
        $x = 'App\\Foo';

        ----
        <?php

        namespace Humbug\App;

        $x = 'Foo';
        $x = '\\Foo';
        $x = 'Humbug\Acme\Foo';
        $x = 'Humbug\Acme\Foo';
        $x = 'Humbug\\Acme\\Foo';
        $x = 'Humbug\App\Foo';

        PHP,
];
