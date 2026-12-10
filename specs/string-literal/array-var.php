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
        title: 'String literal used as a key or value in an array',
    ),

    // TODO: the strings of the array passed to the dynamic call should be prefixed like those of the array assigned to `$x`.
    'Class-like and global strings as keys and values of an array assigned to a variable and of an array passed to a dynamic call' => <<<'PHP'
        <?php

        $x = [
            'Symfony\\Component\\Yaml\\Ya_1' => 'Symfony\\Component\\Yaml\\Ya_1',
            '\\Symfony\\Component\\Yaml\\Ya_1' => '\\Symfony\\Component\\Yaml\\Ya_1',
            'Humbug\\Symfony\\Component\\Yaml\\Ya_1' => 'Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1' => '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            'Closure',
            'usedAttributes',
            'FOO',
            'PHP_EOL',
        ];

        (new X)->foo()([
            'Symfony\\Component\\Yaml\\Ya_1' => 'Symfony\\Component\\Yaml\\Ya_1',
            '\\Symfony\\Component\\Yaml\\Ya_1' => '\\Symfony\\Component\\Yaml\\Ya_1',
            'Humbug\\Symfony\\Component\\Yaml\\Ya_1' => 'Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1' => '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            'Closure',
            'usedAttributes',
            'FOO',
            'PHP_EOL',
        ]);

        ----
        <?php

        namespace Humbug;

        $x = [
            'Humbug\Symfony\Component\Yaml\Ya_1' => 'Humbug\Symfony\Component\Yaml\Ya_1',
            'Humbug\Symfony\Component\Yaml\Ya_1' => 'Humbug\Symfony\Component\Yaml\Ya_1',
            'Humbug\\Symfony\\Component\\Yaml\\Ya_1' => 'Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            'Humbug\Symfony\Component\Yaml\Ya_1' => 'Humbug\Symfony\Component\Yaml\Ya_1',
            'Closure',
            'usedAttributes',
            'FOO',
            'PHP_EOL',
        ];
        (new X)->foo()([
            'Symfony\\Component\\Yaml\\Ya_1' => 'Symfony\\Component\\Yaml\\Ya_1',
            '\\Symfony\\Component\\Yaml\\Ya_1' => '\\Symfony\\Component\\Yaml\\Ya_1',
            'Humbug\\Symfony\\Component\\Yaml\\Ya_1' => 'Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1' => '\\Humbug\\Symfony\\Component\\Yaml\\Ya_1',
            'Closure',
            'usedAttributes',
            'FOO',
            'PHP_EOL',
        ]);

        PHP,

    'Global strings as keys of a list() destructuring' => <<<'PHP'
        <?php

        $array = ['locality' => 'Tunis', 'postal_code' => '1110'];
        list('postal_code' => $zipCode, 'locality' => $locality) = $array;

        ----
        <?php

        namespace Humbug;

        $array = ['locality' => 'Tunis', 'postal_code' => '1110'];
        list('postal_code' => $zipCode, 'locality' => $locality) = $array;

        PHP,

    'Namespaced internal classes as array keys and values' => <<<'PHP'
        <?php

        $subclasses['PDO\\Mysql'] = 'PDO\\Mysql';
        $subclasses['Random\\Randomizer'] = 'Random\\Randomizer';
        $subclasses['Filter\\FilterFailedException'] = 'Filter\\FilterFailedException';

        $x = [
            'Random\\Randomizer' => 'Random\\Randomizer',
            'PDO\\Mysql' => 'PDO\\Mysql',
            'Filter\\FilterFailedException' => 'Filter\\FilterFailedException',
        ];

        ----
        <?php

        namespace Humbug;

        $subclasses['PDO\\Mysql'] = 'PDO\\Mysql';
        $subclasses['Random\\Randomizer'] = 'Random\\Randomizer';
        $subclasses['Filter\\FilterFailedException'] = 'Filter\\FilterFailedException';
        $x = [
            'Random\\Randomizer' => 'Random\\Randomizer',
            'PDO\\Mysql' => 'PDO\\Mysql',
            'Filter\\FilterFailedException' => 'Filter\\FilterFailedException',
        ];

        PHP,

    'Class-like strings as keys of a list() destructuring' => <<<'PHP'
        <?php

        $array = ['Acme\locality' => 'Acme\Foo', 'Acme\postal_code' => 'Acme\Bar'];
        list('Acme\postal_code' => $zipCode, 'Acme\locality' => $locality) = $array;

        ----
        <?php

        namespace Humbug;

        $array = ['Humbug\Acme\locality' => 'Humbug\Acme\Foo', 'Humbug\Acme\postal_code' => 'Humbug\Acme\Bar'];
        list('Acme\postal_code' => $zipCode, 'Acme\locality' => $locality) = $array;

        PHP,
];
