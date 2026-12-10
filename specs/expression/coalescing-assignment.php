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
        minPhpVersion: 70_400,
        title: 'Null coalescing assignment operator',
    ),

    'Assignment of a new internal class instance in the global scope' => <<<'PHP'
        <?php

        $x ??= new stdClass();
        ----
        <?php

        namespace Humbug;

        $x ??= new \stdClass();

        PHP,

    'Assignment of a new internal class instance imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use stdClass;

        $x ??= new stdClass();

        ----
        <?php

        namespace Humbug\Acme;

        use stdClass;

        $x ??= new stdClass();

        PHP,

    'Assignment of a new global class instance in the global scope' => <<<'PHP'
        <?php

        $x ??= new Foo();

        ----
        <?php

        namespace Humbug;

        $x ??= new Foo();

        PHP,

    'Assignment of a new namespaced class instance in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x ??= new Foo();

        ----
        <?php

        namespace Humbug\Acme;

        $x ??= new Foo();

        PHP,

    'Assignment of a new FQ internal class instance in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        $x ??= new \stdClass();
        ----
        <?php

        namespace Humbug\Acme;

        $x ??= new \stdClass();

        PHP,
];
