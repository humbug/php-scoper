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
        title: 'Prefix made of several namespace segments',
        prefix: 'Humbug\Scoped',
    ),

    'Namespace declaration' => <<<'PHP'
        <?php

        namespace Foo;

        ----
        <?php

        namespace Humbug\Scoped\Foo;

        PHP,

    'Already prefixed namespace' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        ----
        <?php

        namespace Humbug\Scoped\Foo;

        PHP,

    'Namespace starting with the first segment of the prefix only' => <<<'PHP'
        <?php

        namespace Humbug\Foo;

        ----
        <?php

        namespace Humbug\Scoped\Humbug\Foo;

        PHP,

    'Namespace starting with the prefix as a string but not as segments' => <<<'PHP'
        <?php

        namespace Humbug\ScopedFoo;

        ----
        <?php

        namespace Humbug\Scoped\Humbug\ScopedFoo;

        PHP,

    'Already prefixed use statement' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        use Humbug\Scoped\Bar\Baz;

        new Baz();

        ----
        <?php

        namespace Humbug\Scoped\Foo;

        use Humbug\Scoped\Bar\Baz;

        new Baz();

        PHP,

    'Already prefixed FQ name' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        new \Humbug\Scoped\Bar\Baz();

        ----
        <?php

        namespace Humbug\Scoped\Foo;

        new \Humbug\Scoped\Bar\Baz();

        PHP,

    'Already prefixed class name string' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        $x = 'Humbug\\Scoped\\Bar\\Baz';
        $y = '\\Humbug\\Scoped\\Bar\\Baz';

        ----
        <?php

        namespace Humbug\Scoped\Foo;

        $x = 'Humbug\\Scoped\\Bar\\Baz';
        $y = 'Humbug\Scoped\Bar\Baz';

        PHP,

    'Already prefixed code scoped again' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Psr\Log;

        use Humbug\Scoped\Psr\Log\LoggerInterface as BaseLogger;

        interface LoggerInterface extends BaseLogger
        {
            public function log(\Humbug\Scoped\Psr\Log\Level $level): void;
        }

        ----
        <?php

        namespace Humbug\Scoped\Psr\Log;

        use Humbug\Scoped\Psr\Log\LoggerInterface as BaseLogger;

        interface LoggerInterface extends BaseLogger
        {
            public function log(\Humbug\Scoped\Psr\Log\Level $level): void;
        }

        PHP,

    'Exposed and excluded symbols' => SpecWithConfig::create(
        exposeGlobalClasses: true,
        exposeConstants: ['Acme\BAZ'],
        exposeClasses: ['Acme\Foo'],
        exposeFunctions: ['Acme\bar'],
        excludeFunctions: ['poly'],
        expectedRecordedClasses: [
            ['Acme\Foo', 'Humbug\Scoped\Acme\Foo'],
            ['G', 'Humbug\Scoped\G'],
        ],
        expectedRecordedFunctions: [
            ['Acme\bar', 'Humbug\Scoped\Acme\bar'],
            ['poly', 'Humbug\Scoped\poly'],
        ],
        spec: <<<'PHP'
            <?php

            namespace Acme {
                class Foo {}
                function bar() {}
                const BAZ = 1;
            }

            namespace {
                class G {}

                if (!function_exists('poly')) {
                    function poly() {}
                }

                new \Acme\Foo();
                \Acme\bar();
                echo \Acme\BAZ;
                $x = 'Acme\Foo';
            }

            ----
            <?php

            namespace Humbug\Scoped\Acme {
                class Foo {}
                \class_alias('Humbug\Scoped\Acme\Foo', 'Acme\Foo', \false);
                function bar() {}
                \define('Acme\BAZ', 1);
            }

            namespace Humbug\Scoped {
                class G {}
                \class_alias('Humbug\Scoped\G', 'G', \false);

                if (!\function_exists('poly') && !\function_exists('Humbug\Scoped\poly')) {
                    function poly() {}
                }

                new \Humbug\Scoped\Acme\Foo();
                \Humbug\Scoped\Acme\bar();
                echo \Acme\BAZ;
                $x = 'Humbug\Scoped\Acme\Foo';
            }

            PHP,
    ),
];
