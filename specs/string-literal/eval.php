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
        title: 'Code evaluated with eval()',
    ),

    'PHP code in a string' => <<<'PHP'
        <?php

        eval('
        <?php

        use Acme\Foo;

        ');

        ----
        <?php

        namespace Humbug;

        eval('<?php

        namespace Humbug;

        ?>

        <?php
        use Humbug\Acme\Foo;
        ');

        PHP,

    'Invalid PHP in a string' => <<<'PHP'
        <?php

        eval('invalid PHP');

        ----
        <?php

        namespace Humbug;

        eval('invalid PHP');

        PHP,

    'Concatenated string' => <<<'PHP'
        <?php

        eval('<?php'.' echo "Hello!";');

        ----
        <?php

        namespace Humbug;

        eval('<?php'.' echo "Hello!";');

        PHP,

    'PHP code in a nowdoc' => <<<'PHP'
        <?php

        eval(<<<'PHP_NOWDOC'
        <?php

        use Acme\Foo;

        PHP_NOWDOC
        );

        eval(<<<'PHP_NOWDOC'
        <?php

        use Acme\Foo;
        PHP_NOWDOC
        );

        ----
        <?php

        namespace Humbug;

        eval(<<<'PHP_NOWDOC'
        <?php

        namespace Humbug;

        use Humbug\Acme\Foo;

        PHP_NOWDOC
        );
        eval(<<<'PHP_NOWDOC'
        <?php

        namespace Humbug;

        use Humbug\Acme\Foo;
        PHP_NOWDOC
        );

        PHP,

    'Non-PHP content in a nowdoc' => <<<'PHP'
        <?php

        eval(<<<'PHP_NOWDOC'
        Not.php
        PHP_NOWDOC
        );

        ----
        <?php

        namespace Humbug;

        eval(<<<'PHP_NOWDOC'
        Not.php
        PHP_NOWDOC
        );

        PHP,

    'PHP code in a heredoc' => <<<'PHP'
        <?php

        eval(<<<PHP_HEREDOC
        <?php

        use Acme\Foo;

        PHP_HEREDOC
        );

        ----
        <?php

        namespace Humbug;

        eval(<<<PHP_HEREDOC
        <?php

        namespace Humbug;

        use Humbug\\Acme\\Foo;

        PHP_HEREDOC
        );

        PHP,

    'String declaring an exposed function' => SpecWithConfig::create(
        exposeFunctions: ['Acme\foo'],
        expectedRecordedFunctions: [
            ['Acme\foo', 'Humbug\Acme\foo'],
        ],
        spec: <<<'PHP'
            <?php

            eval('<?php

            namespace Acme;

            function foo() {}

            ');

            ----
            <?php

            namespace Humbug;

            eval('<?php

            namespace Humbug\Acme;

            function foo() {}

            ');

            PHP,
    ),
];
