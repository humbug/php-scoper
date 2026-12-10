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
        title: 'Constant declaration and usages of the declared constants',
    ),

    'Declaration of constants in the global scope' => <<<'PHP'
        <?php

        const FOO_CONST = foo();
        const X = 'x', Y = '';
        if (!defined('BAR_CONST')) {
            define('BAR_CONST', foo());
        }
        if (!defined('Acme\BAR_CONST')) {
            define('Acme\BAR_CONST', foo());
        }
        if (!defined('FOO_CONST')) {
            define(FOO_CONST, foo());
        }
        if (!defined('FOO_CONST')) {
            define(\FOO_CONST, foo());
        }
        if (!defined('Acme\BAR_CONST')) {
            define(\Acme\BAR_CONST, foo());
        }
        const PHP_VERSION = 81400;
        ----
        <?php

        namespace Humbug;

        const FOO_CONST = foo();
        const X = 'x';
        const Y = '';
        if (!\defined('Humbug\BAR_CONST')) {
            \define('Humbug\BAR_CONST', foo());
        }
        if (!\defined('Humbug\Acme\BAR_CONST')) {
            \define('Humbug\Acme\BAR_CONST', foo());
        }
        if (!\defined('Humbug\FOO_CONST')) {
            \define(\Humbug\FOO_CONST, foo());
        }
        if (!\defined('Humbug\FOO_CONST')) {
            \define(\Humbug\FOO_CONST, foo());
        }
        if (!\defined('Humbug\Acme\BAR_CONST')) {
            \define(\Humbug\Acme\BAR_CONST, foo());
        }
        \define('PHP_VERSION', 81400);

        PHP,

    'Declaration of constants in the global scope with the global namespace excluded' => SpecWithConfig::create(
        excludeNamespaces: [''],
        spec: <<<'PHP'
            <?php

            const FOO_CONST = foo();
            const X = 'x', Y = '';
            if (!defined('BAR_CONST')) {
                define('BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('FOO_CONST')) {
                define(\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }
            ----
            <?php

            namespace {
                const FOO_CONST = \foo();
                const X = 'x';
                const Y = '';
                if (!\defined('BAR_CONST')) {
                    \define('BAR_CONST', \foo());
                }
                if (!\defined('Acme\BAR_CONST')) {
                    \define('Acme\BAR_CONST', \foo());
                }
                if (!\defined('FOO_CONST')) {
                    \define(\FOO_CONST, \foo());
                }
                if (!\defined('FOO_CONST')) {
                    \define(\FOO_CONST, \foo());
                }
                if (!\defined('Acme\BAR_CONST')) {
                    \define(\Acme\BAR_CONST, \foo());
                }
            }

            PHP,
    ),

    'Declaration of exposed constants in the global scope' => SpecWithConfig::create(
        exposeConstants: [
            'FOO_CONST',
            'BAR_CONST',
            'Acme\BAR_CONST',
            'BAZ',
            'Emca\BAZ',
        ],
        spec: <<<'PHP'
            <?php

            const FOO_CONST = foo();
            const X = 'x', Y = '';
            if (!defined('BAR_CONST')) {
                define('BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('FOO_CONST')) {
                define(\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }

            if (!defined('BAZ')) {
                define('BAZ', 'baz');
            }
            if (!defined('Emca\BAZ')) {
                define('Emca\BAZ', 'baz');
            }
            ----
            <?php

            namespace Humbug;

            \define('FOO_CONST', foo());
            const X = 'x';
            const Y = '';
            if (!\defined('BAR_CONST')) {
                \define('BAR_CONST', foo());
            }
            if (!\defined('Acme\BAR_CONST')) {
                \define('Acme\BAR_CONST', foo());
            }
            if (!\defined('FOO_CONST')) {
                \define(\FOO_CONST, foo());
            }
            if (!\defined('FOO_CONST')) {
                \define(\FOO_CONST, foo());
            }
            if (!\defined('Acme\BAR_CONST')) {
                \define(\Acme\BAR_CONST, foo());
            }
            if (!\defined('BAZ')) {
                \define('BAZ', 'baz');
            }
            if (!\defined('Emca\BAZ')) {
                \define('Emca\BAZ', 'baz');
            }

            PHP,
    ),

    'Declaration of grouped constants in the global scope with one of them exposed' => SpecWithConfig::create(
        exposeConstants: ['X'],
        spec: <<<'PHP'
            <?php

            const X = 'x', Y = '';
            ----
            <?php

            namespace Humbug;

            \define('X', 'x');
            const Y = '';

            PHP,
    ),

    'Declaration of grouped constants in the global scope with the global constants exposed' => SpecWithConfig::create(
        exposeGlobalConstants: true,
        spec: <<<'PHP'
            <?php

            const X = 'x', Y = '';
            ----
            <?php

            namespace Humbug;

            \define('X', 'x');
            \define('Y', '');

            PHP,
    ),

    'Constants declaration in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        const FOO_CONST = foo();
        const X = 'x', Y = '';

        if (!defined('BAR_CONST')) {
            define('BAR_CONST', foo());
        }
        if (!defined('Acme\BAR_CONST')) {
            define('Acme\BAR_CONST', foo());
        }
        if (!defined('Acme\FOO_CONST')) {
            define(FOO_CONST, foo());
        }
        if (!defined('FOO_CONST')) {
            define(\FOO_CONST, foo());
        }
        if (!defined('Acme\BAR_CONST')) {
            define(\Acme\BAR_CONST, foo());
        }
        ----
        <?php

        namespace Humbug\Acme;

        const FOO_CONST = foo();
        const X = 'x';
        const Y = '';

        if (!defined('Humbug\BAR_CONST')) {
            define('Humbug\BAR_CONST', foo());
        }
        if (!defined('Humbug\Acme\BAR_CONST')) {
            define('Humbug\Acme\BAR_CONST', foo());
        }
        if (!defined('Humbug\Acme\FOO_CONST')) {
            define(FOO_CONST, foo());
        }
        if (!defined('Humbug\FOO_CONST')) {
            define(\Humbug\FOO_CONST, foo());
        }
        if (!defined('Humbug\Acme\BAR_CONST')) {
            define(\Humbug\Acme\BAR_CONST, foo());
        }

        PHP,

    'Declaration of constants in an excluded namespace' => SpecWithConfig::create(
        excludeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            const X = 'x', Y = '';

            if (!defined('BAR_CONST')) {
                define('BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('Acme\FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('FOO_CONST')) {
                define(\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }
            ----
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            const X = 'x';
            const Y = '';

            if (!defined('Humbug\BAR_CONST')) {
                define('Humbug\BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('Acme\FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('Humbug\FOO_CONST')) {
                define(\Humbug\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }

            PHP,
    ),

    'Exposed constants declaration in a namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\BAR_CONST'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const FOO_CONST = foo();
            const X = 'x', Y = '';

            if (!defined('BAR_CONST')) {
                define('BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('Acme\FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('FOO_CONST')) {
                define(\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }
            ----
            <?php

            namespace Humbug\Acme;

            const FOO_CONST = foo();
            const X = 'x';
            const Y = '';

            if (!defined('Humbug\BAR_CONST')) {
                define('Humbug\BAR_CONST', foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define('Acme\BAR_CONST', foo());
            }
            if (!defined('Humbug\Acme\FOO_CONST')) {
                define(FOO_CONST, foo());
            }
            if (!defined('Humbug\FOO_CONST')) {
                define(\Humbug\FOO_CONST, foo());
            }
            if (!defined('Acme\BAR_CONST')) {
                define(\Acme\BAR_CONST, foo());
            }

            PHP,
    ),

    'Declaration of grouped constants in a namespace with one of them exposed' => SpecWithConfig::create(
        exposeConstants: ['Acme\Y'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const X = 'x', Y = X . 'y', Z = Y . 'z';
            ----
            <?php

            namespace Humbug\Acme;

            const X = 'x';
            \define('Acme\Y', X . 'y');
            const Z = \Acme\Y . 'z';

            PHP,
    ),

    'Exposed namespaced constant used unqualified in its namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\VERSION'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const VERSION = '1.0';
            const OTHER = '2.0';

            echo VERSION;
            echo OTHER;
            echo PHP_EOL;
            echo Sub\VERSION;
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\VERSION', '1.0');
            const OTHER = '2.0';

            echo \Acme\VERSION;
            echo OTHER;
            echo PHP_EOL;
            echo Sub\VERSION;

            PHP,
    ),

    'Excluded namespaced constant used unqualified in its namespace' => SpecWithConfig::create(
        excludeConstants: ['Acme\VERSION'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const VERSION = '1.0';

            echo VERSION;
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\VERSION', '1.0');

            echo \Acme\VERSION;

            PHP,
    ),

    'Constant of an exposed namespace used unqualified in its namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const VERSION = '1.0';

            echo VERSION;
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\VERSION', '1.0');

            echo VERSION;

            PHP,
    ),

    'Namespaced constant exposed with a regex used unqualified in its namespace' => SpecWithConfig::create(
        exposeConstants: ['/^Acme\\\VER.*$/'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            const VERSION = '1.0';

            echo VERSION;
            ----
            <?php

            namespace Humbug\Acme;

            \define('Acme\VERSION', '1.0');

            echo VERSION;

            PHP,
    ),

    'Internal, global and excluded constants used unqualified in an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        excludeConstants: ['EXCLUDED_CONST'],
        spec: <<<'PHP'
            <?php

            namespace {
                const GLOBAL_CONST = 1;
            }

            namespace Acme {
                var_dump(true, FALSE, null);
                echo PHP_EOL;
                echo E_ALL;
                echo GLOBAL_CONST;
                echo EXCLUDED_CONST;
            }
            ----
            <?php

            namespace Humbug {
                const GLOBAL_CONST = 1;
            }

            namespace Humbug\Acme {
                var_dump(true, FALSE, null);
                echo PHP_EOL;
                echo E_ALL;
                echo GLOBAL_CONST;
                echo EXCLUDED_CONST;
            }

            PHP,
    ),

    'Internal constants used unqualified in a namespace whose constants are exposed with a regex' => SpecWithConfig::create(
        exposeConstants: ['/^Acme\\\.*$/'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            var_dump(true, false);
            echo PHP_EOL;
            ----
            <?php

            namespace Humbug\Acme;

            var_dump(true, false);
            echo PHP_EOL;

            PHP,
    ),

    'Exposed namespaced constant used unqualified in another namespace' => SpecWithConfig::create(
        exposeConstants: ['Acme\VERSION'],
        spec: <<<'PHP'
            <?php

            namespace Foo;

            echo VERSION;
            ----
            <?php

            namespace Humbug\Foo;

            echo VERSION;

            PHP,
    ),

    'Declaration of excluded global constants and their fetches in namespaces (token compatibility regression)' => SpecWithConfig::create(
        excludeConstants: [
            'NEW_TOKEN',
            'ANOTHER_NEW_TOKEN',
        ],
        spec: <<<'PHP'
            <?php

            namespace {
                const NEW_TOKEN = 501;
            }

            namespace PHPParser {
                class Lexer {
                    function isNewToken(int $token): bool {
                        return NEW_TOKEN === $token;
                    }

                    function isAnotherNewToken(int $token): bool {
                        if (!defined('ANOTHER_NEW_TOKEN')) {
                            define('ANOTHER_NEW_TOKEN', 502);
                        }

                        return ANOTHER_NEW_TOKEN === $token;
                    }
                }
            }

            namespace FQ_PHPParser {
                class Lexer {
                    function isNewToken(int $token): bool {
                        return \NEW_TOKEN === $token;
                    }

                    function isAnotherNewToken(int $token): bool {
                        if (!defined('ANOTHER_NEW_TOKEN')) {
                            define('ANOTHER_NEW_TOKEN', 502);
                        }

                        return \ANOTHER_NEW_TOKEN === $token;
                    }
                }
            }

            ----
            <?php

            namespace Humbug {
                \define('NEW_TOKEN', 501);
            }

            namespace Humbug\PHPParser {
                class Lexer {
                    function isNewToken(int $token): bool {
                        return NEW_TOKEN === $token;
                    }

                    function isAnotherNewToken(int $token): bool {
                        if (!defined('ANOTHER_NEW_TOKEN')) {
                            define('ANOTHER_NEW_TOKEN', 502);
                        }

                        return ANOTHER_NEW_TOKEN === $token;
                    }
                }
            }

            namespace Humbug\FQ_PHPParser {
                class Lexer {
                    function isNewToken(int $token): bool {
                        return \NEW_TOKEN === $token;
                    }

                    function isAnotherNewToken(int $token): bool {
                        if (!defined('ANOTHER_NEW_TOKEN')) {
                            define('ANOTHER_NEW_TOKEN', 502);
                        }

                        return \ANOTHER_NEW_TOKEN === $token;
                    }
                }
            }

            PHP,
    ),

    'Define check of a global class constant' => <<<'PHP'
        <?php

        if (!defined('Bar::TEST')) {
        }
        if (!defined('\Bar::TEST')) {
        }
        if (!defined('\\Bar::TEST')) {
        }
        ----
        <?php

        namespace Humbug;

        if (!\defined('Humbug\Bar::TEST')) {
        }
        if (!\defined('Humbug\Bar::TEST')) {
        }
        if (!\defined('Humbug\Bar::TEST')) {
        }

        PHP,

    'Define check of a namespaced class constant' => <<<'PHP'
        <?php

        if (!defined('Acme\Bar::TEST')) {
        }
        if (!defined('\Acme\Bar::TEST')) {
        }
        if (!defined('\\Acme\\Bar::TEST')) {
        }
        ----
        <?php

        namespace Humbug;

        if (!\defined('Humbug\Acme\Bar::TEST')) {
        }
        if (!\defined('Humbug\Acme\Bar::TEST')) {
        }
        if (!\defined('Humbug\Acme\Bar::TEST')) {
        }

        PHP,

    'Internal and global constants used unqualified in an exposed namespace' => SpecWithConfig::create(
        exposeNamespaces: ['Acme'],
        spec: <<<'PHP'
            <?php

            namespace {
                const GLOBAL_CONST = 1;
            }

            namespace Acme {
                var_dump(true, FALSE, null);
                echo PHP_EOL;
                echo E_ALL;
                echo GLOBAL_CONST;
            }
            ----
            <?php

            namespace Humbug {
                const GLOBAL_CONST = 1;
            }

            namespace Humbug\Acme {
                var_dump(true, FALSE, null);
                echo PHP_EOL;
                echo E_ALL;
                echo GLOBAL_CONST;
            }

            PHP,
    ),
];
