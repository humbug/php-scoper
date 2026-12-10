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
        title: 'Case-insensitive resolution of imported class names',
    ),

    'Classes imported with a use statement and an aliased use statement and used with a different case in the global scope' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        exposeGlobalFunctions: true,
        spec: <<<'PHP'
            <?php

            namespace Foo {
                class X {}
                class StdClasS {}
            }

            namespace {
                use FOO\x as Y;
                use Foo\stdClass;

                var_dump(new y());
                var_dump(new STDCLASS());
            }
            ----
            <?php

            namespace Humbug\Foo {
                class X {}
                class StdClasS {}
            }

            namespace Humbug {
                use Humbug\FOO\x as Y;
                use Humbug\Foo\stdClass;

                \var_dump(new y());
                \var_dump(new STDCLASS());
            }

            PHP,
    ),

    'Classes imported with a use statement and an aliased use statement and used with a different case in a namespace' => <<<'PHP'
        <?php

        namespace Foo {
            class X {}
            class StdClasS {}
        }

        namespace Bar {
            use FOO\x as Y;
            use Foo\stdClass;

            var_dump(new y());
            var_dump(new STDCLASS());
        }
        ----
        <?php

        namespace Humbug\Foo {
            class X {}
            class StdClasS {}
        }

        namespace Humbug\Bar {
            use Humbug\FOO\x as Y;
            use Humbug\Foo\stdClass;

            var_dump(new y());
            var_dump(new STDCLASS());
        }

        PHP,
];
