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
        title: 'String literal used as a function argument of class-related functions',
    ),

    'Global, FQ, already prefixed and internal classes' => <<<'PHP'
        <?php

        is_a($swift, 'Swift');
        is_a($swift, '\\Swift');
        is_a($swift, 'Humbug\\Swift');
        is_a($swift, '\\Humbug\\Swift');
        is_a($swift, 'DateTime');
        is_a($swift, '\\DateTime');

        is_subclass_of($swift, 'Swift');
        is_subclass_of($swift, '\\Swift');
        is_subclass_of($swift, 'Humbug\\Swift');
        is_subclass_of($swift, '\\Humbug\\Swift');
        is_subclass_of($swift, 'DateTime');
        is_subclass_of($swift, '\\DateTime');
        is_subclass_of('Mailer', 'Swift');
        is_subclass_of('\\Mailer', '\\Swift');
        is_subclass_of('Humbug\\Mailer', 'Humbug\\Swift');
        is_subclass_of('Humbug\\Mailer', 'Humbug\\Swift');
        is_subclass_of('\\Humbug\\Mailer', '\\Humbug\\Swift');
        is_subclass_of('Mailer', 'DateTime');
        is_subclass_of('\\Mailer', '\\DateTime');

        interface_exists($swift);
        interface_exists('Swift');
        interface_exists('\\Swift');
        interface_exists('Humbug\\Swift');
        interface_exists('\\Humbug\\Swift');
        interface_exists('DateTime');
        interface_exists('\\DateTime');

        class_exists($swift);
        class_exists('Swift');
        class_exists('\\Swift');
        class_exists('Humbug\\Swift');
        class_exists('\\Humbug\\Swift');
        class_exists('DateTime');
        class_exists('\\DateTime');

        trait_exists($swift);
        trait_exists('Swift');
        trait_exists('\\Swift');
        trait_exists('Humbug\\Swift');
        trait_exists('\\Humbug\\Swift');
        trait_exists('DateTime');
        trait_exists('\\DateTime');

        class_alias($swift, $swift);
        class_alias('Swift', 'Mailer');
        class_alias('\\Swift', '\\Mailer');
        class_alias('Humbug\Swift', 'Mailer');
        class_alias('\\Humbug\\Swift', '\\Mailer');
        class_alias('DateTime', 'DateTimeInterface');
        class_alias('\\DateTime', '\\DateTimeInterface');

        method_exists($swift, $swift);
        method_exists('Swift', 'Acme\ClassLike');
        method_exists('\\Swift', 'Acme\ClassLike');
        method_exists('Humbug\Swift', 'Acme\ClassLike');
        method_exists('\\Humbug\\Swift', 'Acme\ClassLike');
        method_exists('DateTime', 'Acme\ClassLike');
        method_exists('\\DateTime', 'Acme\ClassLike');

        ----
        <?php

        namespace Humbug;

        \is_a($swift, 'Humbug\Swift');
        \is_a($swift, 'Humbug\Swift');
        \is_a($swift, 'Humbug\\Swift');
        \is_a($swift, 'Humbug\Swift');
        \is_a($swift, 'DateTime');
        \is_a($swift, '\\DateTime');
        \is_subclass_of($swift, 'Humbug\Swift');
        \is_subclass_of($swift, 'Humbug\Swift');
        \is_subclass_of($swift, 'Humbug\\Swift');
        \is_subclass_of($swift, 'Humbug\Swift');
        \is_subclass_of($swift, 'DateTime');
        \is_subclass_of($swift, '\\DateTime');
        \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
        \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
        \is_subclass_of('Humbug\\Mailer', 'Humbug\\Swift');
        \is_subclass_of('Humbug\\Mailer', 'Humbug\\Swift');
        \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
        \is_subclass_of('Humbug\Mailer', 'DateTime');
        \is_subclass_of('Humbug\Mailer', '\\DateTime');
        \interface_exists($swift);
        \interface_exists('Humbug\Swift');
        \interface_exists('Humbug\Swift');
        \interface_exists('Humbug\\Swift');
        \interface_exists('Humbug\Swift');
        \interface_exists('DateTime');
        \interface_exists('\\DateTime');
        \class_exists($swift);
        \class_exists('Humbug\Swift');
        \class_exists('Humbug\Swift');
        \class_exists('Humbug\\Swift');
        \class_exists('Humbug\Swift');
        \class_exists('DateTime');
        \class_exists('\\DateTime');
        \trait_exists($swift);
        \trait_exists('Humbug\Swift');
        \trait_exists('Humbug\Swift');
        \trait_exists('Humbug\\Swift');
        \trait_exists('Humbug\Swift');
        \trait_exists('DateTime');
        \trait_exists('\\DateTime');
        \class_alias($swift, $swift);
        \class_alias('Humbug\Swift', 'Humbug\Mailer');
        \class_alias('Humbug\Swift', 'Humbug\Mailer');
        \class_alias('Humbug\Swift', 'Humbug\Mailer');
        \class_alias('Humbug\Swift', 'Humbug\Mailer');
        \class_alias('DateTime', 'DateTimeInterface');
        \class_alias('\\DateTime', '\\DateTimeInterface');
        \method_exists($swift, $swift);
        \method_exists('Humbug\Swift', 'Acme\ClassLike');
        \method_exists('Humbug\Swift', 'Acme\ClassLike');
        \method_exists('Humbug\Swift', 'Acme\ClassLike');
        \method_exists('Humbug\Swift', 'Acme\ClassLike');
        \method_exists('DateTime', 'Acme\ClassLike');
        \method_exists('\\DateTime', 'Acme\ClassLike');

        PHP,

    'Exposed global class' => SpecWithConfig::create(
        exposeClasses: ['Symfony\Component\Yaml\Yaml', 'Swift'],
        spec: <<<'PHP'
            <?php

            is_a($swift, 'Swift');
            is_a($swift, 'Humbug\\Swift');
            is_a($swift, '\\Humbug\\Swift');
            is_a($swift, 'DateTime');

            is_subclass_of($swift, 'Swift');
            is_subclass_of($swift, 'Humbug\Swift');
            is_subclass_of($swift, '\Humbug\Swift');
            is_subclass_of($swift, 'DateTime');
            is_subclass_of('Mailer', 'Swift');
            is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            is_subclass_of('\Humbug\Mailer', '\Humbug\Swift');
            is_subclass_of('Mailer', 'DateTime');

            interface_exists($swift);
            interface_exists('Swift');
            interface_exists('Humbug\Swift');
            interface_exists('\Humbug\Swift');
            interface_exists('DateTime');

            class_exists($swift);
            class_exists('Swift');
            class_exists('Humbug\Swift');
            class_exists('\Humbug\Swift');
            class_exists('DateTime');

            trait_exists($swift);
            trait_exists('Swift');
            trait_exists('Humbug\Swift');
            trait_exists('\Humbug\Swift');
            trait_exists('DateTime');

            class_alias($swift, $swift);
            class_alias('Swift', 'Mailer');
            class_alias('Humbug\Swift', 'Mailer');
            class_alias('\Humbug\Swift', 'Mailer');
            class_alias('DateTime', 'DateTimeInterface');

            method_exists($swift, $swift);
            method_exists('Swift', 'Acme\ClassLike');
            method_exists('Humbug\Swift', 'Acme\ClassLike');
            method_exists('\Humbug\Swift', 'Acme\ClassLike');
            method_exists('DateTime', 'Acme\ClassLike');

            ----
            <?php

            namespace Humbug;

            \is_a($swift, 'Humbug\Swift');
            \is_a($swift, 'Humbug\\Swift');
            \is_a($swift, 'Humbug\Swift');
            \is_a($swift, 'DateTime');
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'DateTime');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'DateTime');
            \interface_exists($swift);
            \interface_exists('Humbug\Swift');
            \interface_exists('Humbug\Swift');
            \interface_exists('Humbug\Swift');
            \interface_exists('DateTime');
            \class_exists($swift);
            \class_exists('Humbug\Swift');
            \class_exists('Humbug\Swift');
            \class_exists('Humbug\Swift');
            \class_exists('DateTime');
            \trait_exists($swift);
            \trait_exists('Humbug\Swift');
            \trait_exists('Humbug\Swift');
            \trait_exists('Humbug\Swift');
            \trait_exists('DateTime');
            \class_alias($swift, $swift);
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('DateTime', 'DateTimeInterface');
            \method_exists($swift, $swift);
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('DateTime', 'Acme\ClassLike');

            PHP,
    ),

    'Global, already prefixed and internal classes with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [
            'Symfony\Component\Yaml',
            '/^$/',
        ],
        spec: <<<'PHP'
            <?php

            is_a($swift, 'Swift');
            is_a($swift, 'Humbug\\Swift');
            is_a($swift, '\\Humbug\\Swift');
            is_a($swift, 'DateTime');

            is_subclass_of($swift, $swift);
            is_subclass_of($swift, 'Humbug\Swift');
            is_subclass_of($swift, '\Humbug\Swift');
            is_subclass_of($swift, 'DateTime');
            is_subclass_of('Mailer', 'Swift');
            is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            is_subclass_of('\Humbug\Mailer', '\Humbug\Swift');
            is_subclass_of('Mailer', 'DateTime');

            interface_exists($swift);
            interface_exists('Swift');
            interface_exists('Humbug\Swift');
            interface_exists('\Humbug\Swift');
            interface_exists('DateTime');

            class_exists($swift);
            class_exists('Swift');
            class_exists('Humbug\Swift');
            class_exists('\Humbug\Swift');
            class_exists('DateTime');

            trait_exists($swift);
            trait_exists('Swift');
            trait_exists('Humbug\Swift');
            trait_exists('\Humbug\Swift');
            trait_exists('DateTime');

            class_alias($swift, $swift);
            class_alias('Swift', 'Mailer');
            class_alias('Humbug\Swift', 'Mailer');
            class_alias('\Humbug\Swift', 'Mailer');
            class_alias('DateTime', 'DateTimeInterface');

            method_exists($swift, $swift);
            method_exists('Swift', 'Acme\ClassLike');
            method_exists('Humbug\Swift', 'Acme\ClassLike');
            method_exists('\Humbug\Swift', 'Acme\ClassLike');
            method_exists('DateTime', 'Acme\ClassLike');

            ----
            <?php

            namespace {
                \is_a($swift, 'Swift');
                \is_a($swift, 'Humbug\\Swift');
                \is_a($swift, 'Humbug\Swift');
                \is_a($swift, 'DateTime');
                \is_subclass_of($swift, $swift);
                \is_subclass_of($swift, 'Humbug\Swift');
                \is_subclass_of($swift, 'Humbug\Swift');
                \is_subclass_of($swift, 'DateTime');
                \is_subclass_of('Mailer', 'Swift');
                \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
                \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
                \is_subclass_of('Mailer', 'DateTime');
                \interface_exists($swift);
                \interface_exists('Swift');
                \interface_exists('Humbug\Swift');
                \interface_exists('Humbug\Swift');
                \interface_exists('DateTime');
                \class_exists($swift);
                \class_exists('Swift');
                \class_exists('Humbug\Swift');
                \class_exists('Humbug\Swift');
                \class_exists('DateTime');
                \trait_exists($swift);
                \trait_exists('Swift');
                \trait_exists('Humbug\Swift');
                \trait_exists('Humbug\Swift');
                \trait_exists('DateTime');
                \class_alias($swift, $swift);
                \class_alias('Swift', 'Mailer');
                \class_alias('Humbug\Swift', 'Mailer');
                \class_alias('Humbug\Swift', 'Mailer');
                \class_alias('DateTime', 'DateTimeInterface');
                \method_exists($swift, $swift);
                \method_exists('Swift', 'Acme\ClassLike');
                \method_exists('Humbug\Swift', 'Acme\ClassLike');
                \method_exists('Humbug\Swift', 'Acme\ClassLike');
                \method_exists('DateTime', 'Acme\ClassLike');
            }

            PHP,
    ),

    'Global, already prefixed and internal classes with the global functions not exposed' => SpecWithConfig::create(
        exposeGlobalFunctions: false,
        spec: <<<'PHP'
            <?php

            is_a($swift, 'Swift');
            is_a($swift, 'Humbug\\Swift');
            is_a($swift, '\\Humbug\\Swift');
            is_a($swift, 'DateTime');

            is_subclass_of($swift, $swift);
            is_subclass_of($swift, 'Swift');
            is_subclass_of($swift, 'Humbug\Swift');
            is_subclass_of($swift, '\Humbug\Swift');
            is_subclass_of($swift, 'DateTime');
            is_subclass_of('Mailer', 'Swift');
            is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            is_subclass_of('\Humbug\Mailer', '\Humbug\Swift');
            is_subclass_of('Mailer', 'DateTime');

            interface_exists($swift);
            interface_exists('Swift');
            interface_exists('Humbug\Swift');
            interface_exists('\Humbug\Swift');
            interface_exists('DateTime');

            class_exists($swift);
            class_exists('Swift');
            class_exists('Humbug\Swift');
            class_exists('\Humbug\Swift');
            class_exists('DateTime');

            trait_exists($swift);
            trait_exists('Swift');
            trait_exists('Humbug\Swift');
            trait_exists('\Humbug\Swift');
            trait_exists('DateTime');

            class_alias($swift, $swift);
            class_alias('Swift', 'Mailer');
            class_alias('Humbug\Swift', 'Mailer');
            class_alias('\Humbug\Swift', 'Mailer');
            class_alias('DateTime', 'DateTimeInterface');

            method_exists($swift, $swift);
            method_exists('Swift', 'Acme\ClassLike');
            method_exists('Humbug\Swift', 'Acme\ClassLike');
            method_exists('\Humbug\Swift', 'Acme\ClassLike');
            method_exists('DateTime', 'Acme\ClassLike');

            ----
            <?php

            namespace Humbug;

            \is_a($swift, 'Humbug\Swift');
            \is_a($swift, 'Humbug\\Swift');
            \is_a($swift, 'Humbug\Swift');
            \is_a($swift, 'DateTime');
            \is_subclass_of($swift, $swift);
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'Humbug\Swift');
            \is_subclass_of($swift, 'DateTime');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'Humbug\Swift');
            \is_subclass_of('Humbug\Mailer', 'DateTime');
            \interface_exists($swift);
            \interface_exists('Humbug\Swift');
            \interface_exists('Humbug\Swift');
            \interface_exists('Humbug\Swift');
            \interface_exists('DateTime');
            \class_exists($swift);
            \class_exists('Humbug\Swift');
            \class_exists('Humbug\Swift');
            \class_exists('Humbug\Swift');
            \class_exists('DateTime');
            \trait_exists($swift);
            \trait_exists('Humbug\Swift');
            \trait_exists('Humbug\Swift');
            \trait_exists('Humbug\Swift');
            \trait_exists('DateTime');
            \class_alias($swift, $swift);
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('Humbug\Swift', 'Humbug\Mailer');
            \class_alias('DateTime', 'DateTimeInterface');
            \method_exists($swift, $swift);
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('Humbug\Swift', 'Acme\ClassLike');
            \method_exists('DateTime', 'Acme\ClassLike');

            PHP,
    ),

    'Class name formed by concatenated strings' => <<<'PHP'
        <?php

        is_a($swift, 'Swift'.'');
        is_subclass_of($swift, 'Swift'.'');
        is_subclass_of('Mailer'.'', 'Swift'.'');
        interface_exists('Swift'.'');
        class_exists('Swift'.'');
        trait_exists('Swift'.'');
        class_alias('Swift'.'', 'Mailer'.'');
        method_exists('Swift'.'', 'Mailer'.'');

        ----
        <?php

        namespace Humbug;

        \is_a($swift, 'Swift'.'');
        \is_subclass_of($swift, 'Swift'.'');
        \is_subclass_of('Mailer'.'', 'Swift'.'');
        \interface_exists('Swift'.'');
        \class_exists('Swift'.'');
        \trait_exists('Swift'.'');
        \class_alias('Swift'.'', 'Mailer'.'');
        \method_exists('Swift'.'', 'Mailer'.'');

        PHP,

    'FQ global, already prefixed and internal classes resolved with ::class' => <<<'PHP'
        <?php

        namespace Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace {
            is_a($swift, \Swift::class);
            is_a($swift, \Humbug\Swift::class);
            is_a($swift, \DateTime::class);

            is_subclass_of($swift, \Swift::class);
            is_subclass_of($swift, \Humbug\Swift::class);
            is_subclass_of($swift, \DateTime::class);
            is_subclass_of(\Mailer::class, \Swift::class);
            is_subclass_of(\Humbug\Mailer::class, \Humbug\Swift::class);
            is_subclass_of(\Mailer::class, \DateTime::class);

            interface_exists($swift);
            interface_exists(\Swift::class);
            interface_exists(\Humbug\Swift::class);
            interface_exists(\DateTime::class);

            class_exists($swift);
            class_exists(\Swift::class);
            class_exists(\Humbug\Swift::class);
            class_exists(\DateTime::class);

            trait_exists($swift);
            trait_exists(\Swift::class);
            trait_exists(\Humbug\Swift::class);
            trait_exists(\DateTime::class);

            class_alias($swift, $swift);
            class_alias(\Swift::class, \Mailer::class);
            class_alias(\Humbug\Swift::class, \Mailer::class);
            class_alias(\DateTime::class, \DateTimeInterface::class);

            method_exists($swift, $swift);
            method_exists(\Swift::class, 'Acme\ClassLike');
            method_exists(\Humbug\Swift::class, 'Acme\ClassLike');
            method_exists(\DateTime::class, 'Acme\ClassLike');
        }
        ----
        <?php

        namespace Humbug\Symfony\Component\Yaml {
            class Yaml {}
        }

        namespace Humbug {
            \is_a($swift, \Humbug\Swift::class);
            \is_a($swift, \Humbug\Swift::class);
            \is_a($swift, \DateTime::class);

            \is_subclass_of($swift, \Humbug\Swift::class);
            \is_subclass_of($swift, \Humbug\Swift::class);
            \is_subclass_of($swift, \DateTime::class);
            \is_subclass_of(\Humbug\Mailer::class, \Humbug\Swift::class);
            \is_subclass_of(\Humbug\Mailer::class, \Humbug\Swift::class);
            \is_subclass_of(\Humbug\Mailer::class, \DateTime::class);

            \interface_exists($swift);
            \interface_exists(\Humbug\Swift::class);
            \interface_exists(\Humbug\Swift::class);
            \interface_exists(\DateTime::class);

            \class_exists($swift);
            \class_exists(\Humbug\Swift::class);
            \class_exists(\Humbug\Swift::class);
            \class_exists(\DateTime::class);

            \trait_exists($swift);
            \trait_exists(\Humbug\Swift::class);
            \trait_exists(\Humbug\Swift::class);
            \trait_exists(\DateTime::class);

            \class_alias($swift, $swift);
            \class_alias(\Humbug\Swift::class, \Humbug\Mailer::class);
            \class_alias(\Humbug\Swift::class, \Humbug\Mailer::class);
            \class_alias(\DateTime::class, \DateTimeInterface::class);

            \method_exists($swift, $swift);
            \method_exists(\Humbug\Swift::class, 'Acme\ClassLike');
            \method_exists(\Humbug\Swift::class, 'Acme\ClassLike');
            \method_exists(\DateTime::class, 'Acme\ClassLike');
        }

        PHP,

    // TODO: `ChannelCredentials` is the internal class `Grpc\ChannelCredentials` referenced relative to its namespace: it should be made FQ as `\Grpc\ChannelCredentials`, since `Humbug\Grpc\ChannelCredentials` does not exist.
    'Class of the current namespace as a method_exists() argument in a namespace (regression)' => <<<'PHP'
        <?php

        namespace Grpc;

        class BaseStub
        {
            function __construct()
            {
                if (!method_exists('Grpc\ChannelCredentials', 'isDefaultRootsPemSet') ||
                    !ChannelCredentials::isDefaultRootsPemSet()) {
                    $ssl_roots = file_get_contents(
                        dirname(__FILE__).'/../../etc/roots.pem'
                    );
                    ChannelCredentials::setDefaultRootsPem($ssl_roots);
                }
            }
        }
        ----
        <?php

        namespace Humbug\Grpc;

        class BaseStub
        {
            function __construct()
            {
                if (!method_exists('Grpc\ChannelCredentials', 'isDefaultRootsPemSet') ||
                    !ChannelCredentials::isDefaultRootsPemSet()) {
                    $ssl_roots = file_get_contents(
                        dirname(__FILE__).'/../../etc/roots.pem'
                    );
                    ChannelCredentials::setDefaultRootsPem($ssl_roots);
                }
            }
        }

        PHP,

    'Global, namespaced and internal classes in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        class_exists('Swift');
        class_exists('\\Swift');
        \class_exists('Swift');
        class_exists('Acme\\Swift');
        class_exists('Humbug\\Acme\\Swift');
        class_exists('DateTime');
        is_a($x, 'Swift');
        method_exists('Swift', 'foo');

        ----
        <?php

        namespace Humbug\Acme;

        class_exists('Humbug\Swift');
        class_exists('Humbug\Swift');
        \class_exists('Humbug\Swift');
        class_exists('Humbug\Acme\Swift');
        class_exists('Humbug\\Acme\\Swift');
        class_exists('DateTime');
        is_a($x, 'Humbug\Swift');
        method_exists('Humbug\Swift', 'foo');

        PHP,

    'Excluded classes' => SpecWithConfig::create(
        excludeClasses: ['Acme\ExcludedClass', 'GlobalExcluded'],
        spec: <<<'PHP'
            <?php

            is_a($x, 'Acme\\ExcludedClass');
            is_subclass_of('GlobalExcluded', 'Acme\\ExcludedClass');
            interface_exists('GlobalExcluded');
            class_exists('Acme\\ExcludedClass');
            class_exists('GlobalExcluded');
            trait_exists('GlobalExcluded');
            class_alias('Acme\\ExcludedClass', 'Acme\\Alias');
            method_exists('Acme\\ExcludedClass', 'foo');
            method_exists('GlobalExcluded', 'foo');

            ----
            <?php

            namespace Humbug;

            \is_a($x, 'Acme\\ExcludedClass');
            \is_subclass_of('GlobalExcluded', 'Acme\\ExcludedClass');
            \interface_exists('GlobalExcluded');
            \class_exists('Acme\\ExcludedClass');
            \class_exists('GlobalExcluded');
            \trait_exists('GlobalExcluded');
            \class_alias('Acme\\ExcludedClass', 'Humbug\Acme\Alias');
            \method_exists('Acme\\ExcludedClass', 'foo');
            \method_exists('GlobalExcluded', 'foo');

            PHP,
    ),

    'Namespaced internal classes' => <<<'PHP'
        <?php

        class_exists('Random\\Randomizer');
        class_exists('\\Random\\Randomizer');
        is_a($x, 'Random\\Randomizer');
        method_exists('Random\\Randomizer', 'getInt');

        ----
        <?php

        namespace Humbug;

        \class_exists('Random\\Randomizer');
        \class_exists('\\Random\\Randomizer');
        \is_a($x, 'Random\\Randomizer');
        \method_exists('Random\\Randomizer', 'getInt');

        PHP,

    // TODO: the `enum_exists()` argument should be prefixed like the `class_exists()` one.
    'Class name as an argument of enum_exists()' => <<<'PHP'
        <?php

        class_exists('Swift');
        enum_exists('Swift');
        ----
        <?php

        namespace Humbug;

        \class_exists('Humbug\Swift');
        \enum_exists('Swift');

        PHP,

    // TODO: function names are case-insensitive: the `Class_Exists()` argument should be prefixed like the `class_exists()` one.
    'Class name as an argument of a function called with a different case' => <<<'PHP'
        <?php

        class_exists('Swift');
        Class_Exists('Swift');
        ----
        <?php

        namespace Humbug;

        \class_exists('Humbug\Swift');
        \Class_Exists('Swift');

        PHP,

    'Class of an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Symfony\Component\Yaml'],
        spec: <<<'PHP'
            <?php

            is_a($x, 'Symfony\\Component\\Yaml\\Yaml');
            is_subclass_of($x, '\\Symfony\\Component\\Yaml\\Yaml');
            interface_exists('Symfony\\Component\\Yaml\\Yaml');
            class_exists('Symfony\\Component\\Yaml\\Yaml');
            class_exists('\\Symfony\\Component\\Yaml\\Yaml');
            class_exists('Humbug\\Symfony\\Component\\Yaml\\Yaml');
            trait_exists('Symfony\\Component\\Yaml\\Yaml');
            class_alias('Symfony\\Component\\Yaml\\Yaml', 'Symfony\\Component\\Yaml\\Alias');
            method_exists('Symfony\\Component\\Yaml\\Yaml', 'parse');
            ----
            <?php

            namespace Humbug;

            \is_a($x, 'Symfony\\Component\\Yaml\\Yaml');
            \is_subclass_of($x, '\\Symfony\\Component\\Yaml\\Yaml');
            \interface_exists('Symfony\\Component\\Yaml\\Yaml');
            \class_exists('Symfony\\Component\\Yaml\\Yaml');
            \class_exists('\\Symfony\\Component\\Yaml\\Yaml');
            \class_exists('Humbug\\Symfony\\Component\\Yaml\\Yaml');
            \trait_exists('Symfony\\Component\\Yaml\\Yaml');
            \class_alias('Symfony\\Component\\Yaml\\Yaml', 'Symfony\\Component\\Yaml\\Alias');
            \method_exists('Symfony\\Component\\Yaml\\Yaml', 'parse');

            PHP,
    ),
];
