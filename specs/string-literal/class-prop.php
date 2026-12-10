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
        title: 'String literal assigned as a property default value',
    ),

    'Namespaced classes, FQ and already prefixed, as property default values in the global scope' => <<<'PHP'
        <?php

        class Foo {
            private $x = 'Symfony\\Component\\Yaml\\Ya_1';
            private $x = '\\Symfony\\Component\\Yaml\\Ya_1';
            private $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            private $x = '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1';
        }

        ----
        <?php

        namespace Humbug;

        class Foo {
            private $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
            private $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
            private $x = 'Humbug\\Symfony\\Component\\Yaml\\Ya_1';
            private $x = 'Humbug\Symfony\Component\Yaml\Ya_1';
        }

        PHP,

    'Namespaced class as static, typed and promoted property default values in a namespace' => <<<'PHP'
        <?php

        namespace App;

        class Foo {
            public static $a = 'Acme\Foo';
            public string $b = 'Acme\Foo';

            public function __construct(private string $c = 'Acme\Foo') {}
        }

        ----
        <?php

        namespace Humbug\App;

        class Foo {
            public static $a = 'Humbug\Acme\Foo';
            public string $b = 'Humbug\Acme\Foo';

            public function __construct(private string $c = 'Humbug\Acme\Foo') {}
        }

        PHP,

    'Global class as property default value in a namespace' => <<<'PHP'
        <?php

        namespace App;

        class Foo {
            public $a = 'Foo';
        }

        ----
        <?php

        namespace Humbug\App;

        class Foo {
            public $a = 'Foo';
        }

        PHP,
];
