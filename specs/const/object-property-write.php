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

// https://wiki.php.net/rfc/const_object_property_write
return [
    'meta' => new Meta(
        title: 'Writing to a property of an object held by a constant (PHP 8.6)',
    ),

    'Constant fetch with a property write in the global scope' => <<<'PHP'
        <?php

        const DEFAULTS = new stdClass();

        DEFAULTS->name = 'acme';
        \DEFAULTS->name = 'acme';
        Registry::INSTANCE->count = 1;
        \X\Registry::INSTANCE->nested->value = 2;

        ----
        <?php

        namespace Humbug;

        const DEFAULTS = new \stdClass();
        \Humbug\DEFAULTS->name = 'acme';
        \Humbug\DEFAULTS->name = 'acme';
        Registry::INSTANCE->count = 1;
        \Humbug\X\Registry::INSTANCE->nested->value = 2;

        PHP,

    'Constant fetch with a property write in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Registry;
        use const X\CONFIG;

        const DEFAULTS = new \stdClass();

        DEFAULTS->name = 'acme';
        \Acme\DEFAULTS->name = 'acme';
        CONFIG->debug = true;
        \X\CONFIG->debug = true;
        Registry::INSTANCE->count = 1;
        \X\Registry::INSTANCE->nested->value = 2;

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Registry;
        use const Humbug\X\CONFIG;

        const DEFAULTS = new \stdClass();

        DEFAULTS->name = 'acme';
        \Humbug\Acme\DEFAULTS->name = 'acme';
        CONFIG->debug = true;
        \Humbug\X\CONFIG->debug = true;
        Registry::INSTANCE->count = 1;
        \Humbug\X\Registry::INSTANCE->nested->value = 2;

        PHP,

    'Constant fetch of an exposed namespaced constant with a property write in a namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\DEFAULTS'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const DEFAULTS = new \stdClass();

            \Acme\DEFAULTS->name = 'acme';

            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\DEFAULTS', new \stdClass());

            \Acme\DEFAULTS->name = 'acme';

            PHP,
    ),

    'Constant fetch of an exposed global constant with a property write in the global scope' => SpecWithConfig::create(
        exposeConstants: ['DEFAULTS'],
        spec: <<<'PHP'
            <?php

            const DEFAULTS = new \stdClass();

            DEFAULTS->name = 'acme';
            \DEFAULTS->name = 'acme';
            ----
            <?php

            namespace Humbug;

            \define('DEFAULTS', new \stdClass());
            \DEFAULTS->name = 'acme';
            \DEFAULTS->name = 'acme';

            PHP,
    ),
];
