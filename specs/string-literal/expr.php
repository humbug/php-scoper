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
        title: 'String literal used in an expression',
    ),

    'Namespaced classes in a comparison expression in a namespace' => <<<'PHP'
        <?php

        namespace Composer\Package\Loader;

        if ($class !== 'Composer\Package\CompletePackage' && $class !== 'Composer\Package\RootPackage') {
            trigger_error('The $class arg is deprecated, please reach out to Composer maintainers ASAP if you still need this.', E_USER_DEPRECATED);
        }

        ----
        <?php

        namespace Humbug\Composer\Package\Loader;

        if ($class !== 'Humbug\Composer\Package\CompletePackage' && $class !== 'Humbug\Composer\Package\RootPackage') {
            trigger_error('The $class arg is deprecated, please reach out to Composer maintainers ASAP if you still need this.', E_USER_DEPRECATED);
        }

        PHP,

    'Invalid class names in a comparison' => <<<'PHP'
        <?php

        namespace Composer\Package\Loader;

        if ($class !== '1Composer\Package\CompletePackage' && $class !== '0Composer\Package\RootPackage') {
            trigger_error('The $class arg is deprecated, please reach out to Composer maintainers ASAP if you still need this.', E_USER_DEPRECATED);
        }

        ----
        <?php

        namespace Humbug\Composer\Package\Loader;

        if ($class !== '1Composer\Package\CompletePackage' && $class !== '0Composer\Package\RootPackage') {
            trigger_error('The $class arg is deprecated, please reach out to Composer maintainers ASAP if you still need this.', E_USER_DEPRECATED);
        }

        PHP,

    'Namespaced class in other expressions' => <<<'PHP'
        <?php

        namespace App;

        $x = $y ? 'Acme\Foo' : 'Acme\Bar';
        $x = $y ?: 'Acme\Foo';
        $x = $y ?? 'Acme\Foo';
        $x .= 'Acme\Foo';
        $x = (string) 'Acme\Foo';
        $x = $a['Acme\Foo'];
        print 'Acme\Foo';
        $f = fn () => 'Acme\Foo';

        function gen() {
            yield 'Acme\Foo';
            yield 'Acme\Bar' => 1;
        }

        ----
        <?php

        namespace Humbug\App;

        $x = $y ? 'Humbug\Acme\Foo' : 'Humbug\Acme\Bar';
        $x = $y ?: 'Humbug\Acme\Foo';
        $x = $y ?? 'Humbug\Acme\Foo';
        $x .= 'Humbug\Acme\Foo';
        $x = (string) 'Humbug\Acme\Foo';
        $x = $a['Humbug\Acme\Foo'];
        print 'Humbug\Acme\Foo';
        $f = fn () => 'Humbug\Acme\Foo';

        function gen() {
            yield 'Humbug\Acme\Foo';
            yield 'Humbug\Acme\Bar' => 1;
        }

        PHP,

    // TODO: these strings should be prefixed like the ones in `print` and class constants.
    'Class-like strings in echo, match arms, case labels, enum case values and static variables' => <<<'PHP'
        <?php

        print 'Acme\\Foo';
        echo 'Acme\\Foo';

        class A {
            const X = 'Acme\\Foo';
        }

        $x = match ($y) {
            'Acme\\Foo' => 'Acme\\Foo',
        };

        switch ($y) {
            case 'Acme\\Foo':
                break;
        }

        enum E: string {
            case Foo = 'Acme\\Foo';
        }

        function f() {
            static $x = 'Acme\\Foo';
        }
        ----
        <?php

        namespace Humbug;

        print 'Humbug\Acme\Foo';
        echo 'Acme\\Foo';
        class A {
            const X = 'Humbug\Acme\Foo';
        }
        $x = match ($y) {
            'Acme\\Foo' => 'Acme\\Foo',
        };
        switch ($y) {
            case 'Acme\\Foo':
                break;
        }
        enum E: string {
            case Foo = 'Acme\\Foo';
        }
        function f() {
            static $x = 'Acme\\Foo';
        }

        PHP,
];
