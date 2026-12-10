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
        title: 'A namespace name matches the namespace itself and its sub-namespaces only',
    ),

    'excluded namespace name' => SpecWithConfig::create(
        excludeNamespaces: ['Psr'],
        spec: <<<'PHP'
            <?php

            namespace Psr\Http\Message {
                class Response {}
            }

            namespace Nyholm\Psr7 {
                class Response {}
            }

            namespace PsrExt {
                class Response {}
            }

            namespace {
                new \Psr\Http\Message\Response();
                new \Nyholm\Psr7\Response();
                new \PsrExt\Response();
            }

            ----
            <?php

            namespace Psr\Http\Message {
                class Response {}
            }

            namespace Humbug\Nyholm\Psr7 {
                class Response {}
            }

            namespace Humbug\PsrExt {
                class Response {}
            }

            namespace Humbug {
                new \Psr\Http\Message\Response();
                new \Humbug\Nyholm\Psr7\Response();
                new \Humbug\PsrExt\Response();
            }

            PHP,
    ),

    'excluded namespace name: functions and constants' => SpecWithConfig::create(
        excludeNamespaces: ['Psr'],
        spec: <<<'PHP'
            <?php

            namespace Psr\Log {
                function foo() {}
                const LEVEL = 1;
            }

            namespace Nyholm\Psr7 {
                function foo() {}
                const VERSION = 1;
            }

            namespace {
                \Psr\Log\foo();
                \Nyholm\Psr7\foo();
                echo \Psr\Log\LEVEL;
                echo \Nyholm\Psr7\VERSION;
            }

            ----
            <?php

            namespace Psr\Log {
                function foo() {}
                const LEVEL = 1;
            }

            namespace Humbug\Nyholm\Psr7 {
                function foo() {}
                const VERSION = 1;
            }

            namespace Humbug {
                \Psr\Log\foo();
                \Humbug\Nyholm\Psr7\foo();
                echo \Psr\Log\LEVEL;
                echo \Humbug\Nyholm\Psr7\VERSION;
            }

            PHP,
    ),

    'excluded namespace name: use statements' => SpecWithConfig::create(
        excludeNamespaces: ['Psr'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Psr\Http\Message\Response;
            use Nyholm\Psr7\Request;
            use function Psr\Log\foo;
            use function Nyholm\Psr7\bar;
            use const Psr\Log\LEVEL;
            use const Nyholm\Psr7\VERSION;

            new Response();
            new Request();
            foo();
            bar();
            echo LEVEL;
            echo VERSION;

            ----
            <?php

            namespace Humbug\Acme;

            use Psr\Http\Message\Response;
            use Humbug\Nyholm\Psr7\Request;
            use function Psr\Log\foo;
            use function Humbug\Nyholm\Psr7\bar;
            use const Psr\Log\LEVEL;
            use const Humbug\Nyholm\Psr7\VERSION;

            new Response();
            new Request();
            foo();
            bar();
            echo LEVEL;
            echo VERSION;

            PHP,
    ),

    'excluded namespace name: string literals' => SpecWithConfig::create(
        excludeNamespaces: ['Psr'],
        spec: <<<'PHP'
            <?php

            $x = 'Psr\Http\Message\Response';
            $x = 'Nyholm\Psr7\Response';
            $x = 'PsrExt\Response';

            ----
            <?php

            namespace Humbug;

            $x = 'Psr\Http\Message\Response';
            $x = 'Humbug\Nyholm\Psr7\Response';
            $x = 'Humbug\PsrExt\Response';

            PHP,
    ),

    'excluded namespace name with several segments' => SpecWithConfig::create(
        excludeNamespaces: ['Acme\Foo'],
        spec: <<<'PHP'
            <?php

            namespace Acme\Foo\Bar {
                class X {}
            }

            namespace Acme\FooBar {
                class X {}
            }

            namespace {
                new \Acme\Foo\Bar\X();
                new \Acme\FooBar\X();
            }

            ----
            <?php

            namespace Acme\Foo\Bar {
                class X {}
            }

            namespace Humbug\Acme\FooBar {
                class X {}
            }

            namespace Humbug {
                new \Acme\Foo\Bar\X();
                new \Humbug\Acme\FooBar\X();
            }

            PHP,
    ),

    'excluded namespace name with several segments sharing a prefix with other namespaces' => SpecWithConfig::create(
        excludeNamespaces: ['Symfony\Component'],
        spec: <<<'PHP'
            <?php

            namespace Symfony\Component {
                class Ya_1 {}
            }

            namespace Symfony\Component\Yaml {
                class Ya_1 {}
            }

            namespace Symfony\ComponentSomething {
                class Ya_1 {}
            }

            namespace Symfony\ComponentSomething\Yaml {
                class Ya_1 {}
            }

            namespace {
                new \Symfony\Component\Ya_1();
                new \Symfony\Component\Yaml\Ya_1();
                new \Symfony\ComponentSomething\Ya_1();
                new \Symfony\ComponentSomething\Yaml\Ya_1();

                $x = 'Symfony\Component\Ya_1';
                $x = 'Symfony\Component\Yaml\Ya_1';
                $x = 'Symfony\ComponentSomething\Ya_1';
                $x = 'Symfony\ComponentSomething\Yaml\Ya_1';
            }

            ----
            <?php

            namespace Symfony\Component {
                class Ya_1 {}
            }

            namespace Symfony\Component\Yaml {
                class Ya_1 {}
            }

            namespace Humbug\Symfony\ComponentSomething {
                class Ya_1 {}
            }

            namespace Humbug\Symfony\ComponentSomething\Yaml {
                class Ya_1 {}
            }

            namespace Humbug {
                new \Symfony\Component\Ya_1();
                new \Symfony\Component\Yaml\Ya_1();
                new \Humbug\Symfony\ComponentSomething\Ya_1();
                new \Humbug\Symfony\ComponentSomething\Yaml\Ya_1();

                $x = 'Symfony\Component\Ya_1';
                $x = 'Symfony\Component\Yaml\Ya_1';
                $x = 'Humbug\Symfony\ComponentSomething\Ya_1';
                $x = 'Humbug\Symfony\ComponentSomething\Yaml\Ya_1';
            }

            PHP,
    ),

    'excluded namespace name sharing a prefix with other namespaces' => SpecWithConfig::create(
        excludeNamespaces: ['WP'],
        spec: <<<'PHP'
            <?php

            new \WP\X();
            new \WP_CLI\Utils\X();
            new \WpOrg\Requests\Requests();

            ----
            <?php

            namespace Humbug;

            new \WP\X();
            new \Humbug\WP_CLI\Utils\X();
            new \Humbug\WpOrg\Requests\Requests();

            PHP,
    ),

    'exposed namespace name' => SpecWithConfig::create(
        exposeNamespaces: ['Psr'],
        expectedRecordedClasses: [
            ['Psr\Http\Message\Response', 'Humbug\Psr\Http\Message\Response'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Psr\Http\Message {
                class Response {}
            }

            namespace Nyholm\Psr7 {
                class Response {}
            }

            namespace PsrExt {
                class Response {}
            }

            ----
            <?php

            namespace Humbug\Psr\Http\Message {
                class Response {}
                \class_alias('Humbug\Psr\Http\Message\Response', 'Psr\Http\Message\Response', \false);
            }

            namespace Humbug\Nyholm\Psr7 {
                class Response {}
            }

            namespace Humbug\PsrExt {
                class Response {}
            }

            PHP,
    ),

    'exposed namespace name: functions and constants' => SpecWithConfig::create(
        exposeNamespaces: ['Psr'],
        expectedRecordedFunctions: [
            ['Psr\Log\foo', 'Humbug\Psr\Log\foo'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Psr\Log {
                function foo() {}
                const LEVEL = 1;
            }

            namespace Nyholm\Psr7 {
                function foo() {}
                const VERSION = 1;
            }

            ----
            <?php

            namespace Humbug\Psr\Log {
                function foo() {}
                \define('Psr\Log\LEVEL', 1);
            }

            namespace Humbug\Nyholm\Psr7 {
                function foo() {}
                const VERSION = 1;
            }

            PHP,
    ),
];
