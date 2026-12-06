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

return [
    'meta' => new Meta(
        title: 'Prefix made of several namespace segments',
        prefix: 'Humbug\Scoped',
    ),

    'Namespace' => <<<'PHP'
        <?php

        namespace Foo;

        ----
        <?php

        namespace Humbug\Scoped\Foo;


        PHP,

    // TODO: should not be prefixed again: https://github.com/humbug/php-scoper/issues/1098
    'Already prefixed namespace' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        ----
        <?php

        namespace Humbug\Scoped\Humbug\Scoped\Foo;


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

    // TODO: should not be prefixed again: https://github.com/humbug/php-scoper/issues/1098
    'Already prefixed use statement' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        use Humbug\Scoped\Bar\Baz;

        new Baz();

        ----
        <?php

        namespace Humbug\Scoped\Humbug\Scoped\Foo;

        use Humbug\Scoped\Humbug\Scoped\Bar\Baz;
        new Baz();

        PHP,

    // TODO: should not be prefixed again: https://github.com/humbug/php-scoper/issues/1098
    'Already prefixed fully qualified name' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        new \Humbug\Scoped\Bar\Baz();

        ----
        <?php

        namespace Humbug\Scoped\Humbug\Scoped\Foo;

        new \Humbug\Scoped\Humbug\Scoped\Bar\Baz();

        PHP,

    // TODO: should not be prefixed again: https://github.com/humbug/php-scoper/issues/1098
    'Already prefixed class name string' => <<<'PHP'
        <?php

        namespace Humbug\Scoped\Foo;

        $x = 'Humbug\\Scoped\\Bar\\Baz';
        $y = '\\Humbug\\Scoped\\Bar\\Baz';

        ----
        <?php

        namespace Humbug\Scoped\Humbug\Scoped\Foo;

        $x = 'Humbug\Scoped\Humbug\Scoped\Bar\Baz';
        $y = 'Humbug\Scoped\Humbug\Scoped\Bar\Baz';

        PHP,

    // TODO: should not be prefixed again: https://github.com/humbug/php-scoper/issues/1098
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

        namespace Humbug\Scoped\Humbug\Scoped\Psr\Log;

        use Humbug\Scoped\Humbug\Scoped\Psr\Log\LoggerInterface as BaseLogger;
        interface LoggerInterface extends BaseLogger
        {
            public function log(\Humbug\Scoped\Humbug\Scoped\Psr\Log\Level $level): void;
        }

        PHP,
];
