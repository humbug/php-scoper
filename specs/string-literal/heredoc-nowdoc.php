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
        title: 'Strings, nowdocs and heredocs containing PHP code',
    ),

    'PHP code in a string' => <<<'PHP'
        <?php

        $x = '
        <?php

        use Acme\Foo;

        ';

        ----
        <?php

        namespace Humbug;

        $x = '
        <?php

        use Acme\Foo;

        ';

        PHP,

    'Invalid PHP in a string' => <<<'PHP'
        <?php

        $x = '
        <?php

        private foo() {}

        ';

        ----
        <?php

        namespace Humbug;

        $x = '
        <?php

        private foo() {}

        ';

        PHP,

    'PHP code in a nowdoc' => <<<'PHP'
        <?php

        $x = <<<'PHP_NOWDOC'
        <?php

        use Acme\Foo;

        PHP_NOWDOC;
        ----
        <?php

        namespace Humbug;

        $x = <<<'PHP_NOWDOC'
        <?php

        namespace Humbug;

        use Humbug\Acme\Foo;

        PHP_NOWDOC;

        PHP,

    'Non-PHP content in a nowdoc' => <<<'PHP'
        <?php

        $x = <<<'PHP_NOWDOC'
        Not.php
        PHP_NOWDOC;

        ----
        <?php

        namespace Humbug;

        $x = <<<'PHP_NOWDOC'
        Not.php
        PHP_NOWDOC;

        PHP,

    'Invalid PHP in a nowdoc' => <<<'PHP'
        <?php

        $x = <<<'PHP_NOWDOC'
        <?php

        static foo() {}
        PHP_NOWDOC;

        ----
        <?php

        namespace Humbug;

        $x = <<<'PHP_NOWDOC'
        <?php

        static foo() {}
        PHP_NOWDOC;

        PHP,

    'Empty nowdoc' => <<<'PHP'
        <?php

        $x = <<<'PHP_NOWDOC'
        PHP_NOWDOC;

        ----
        <?php

        namespace Humbug;

        $x = <<<'PHP_NOWDOC'
        PHP_NOWDOC;

        PHP,

    'PHP code in a heredoc' => <<<'PHP'
        <?php

        $x = <<<PHP_HEREDOC
        <?php

        use Acme\Foo;

        PHP_HEREDOC;

        ----
        <?php

        namespace Humbug;

        $x = <<<PHP_HEREDOC
        <?php

        use Acme\Foo;

        PHP_HEREDOC;

        PHP,

    // As per the RFC: https://wiki.php.net/rfc/flexible_heredoc_nowdoc_syntaxes
    'Heredoc closing marker indentation' => SpecWithConfig::create(
        phpVersionUsed: 70_200,
        spec: <<<'PHP'
            <?php

            // no indentation
            echo <<<END
                  a
                 b
                c
            END;

            // 4 spaces of indentation
            echo <<<END
                  a
                 b
                c
                END;

            ----
            <?php

            namespace Humbug;

            // no indentation
            echo <<<END
                  a
                 b
                c
            END;
            // 4 spaces of indentation
            echo <<<END
                  a
                 b
                c
                END;

            PHP,
    ),

    'Nowdoc closing marker indentation' => SpecWithConfig::create(
        phpVersionUsed: 70_200,
        spec: <<<'PHP'
            <?php

            // no indentation
            echo <<<'END'
                  a
                 b
                c
            END;

            // 4 spaces of indentation
            echo <<<'END'
                  a
                 b
                c
                END;
            ----
            <?php

            namespace Humbug;

            // no indentation
            echo <<<'END'
                  a
                 b
                c
            END;
            // 4 spaces of indentation
            echo <<<'END'
                  a
                 b
                c
                END;

            PHP,
    ),
];
