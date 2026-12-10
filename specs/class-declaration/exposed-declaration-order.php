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
        title: 'Class aliases of classes exposed with a regex declared in any order',
        exposeClasses: ['/.h*/'],
    ),

    'Declaration of a global class implementing a global interface declared before it (PHP 8.1 polyfill)' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            interface StringableLike {}
            class PhpTokens implements StringableLike {}

            ----
            <?php

            namespace Humbug;

            interface StringableLike {}
            \class_alias('Humbug\StringableLike', 'StringableLike', \false);
            class PhpTokens implements \Humbug\StringableLike {}
            \class_alias('Humbug\PhpTokens', 'PhpTokens', \false);

            PHP,
        expectedRecordedClasses: [
            ['StringableLike', 'Humbug\StringableLike'],
            ['PhpTokens', 'Humbug\PhpTokens'],
        ],
    ),

    'Declaration of a global class implementing a global interface declared after it (PHP 8.1 polyfill)' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            class PhpTokens implements StringableLike {}
            interface StringableLike {}

            ----
            <?php

            namespace Humbug;

            class PhpTokens implements \Humbug\StringableLike {}
            \class_alias('Humbug\PhpTokens', 'PhpTokens', \false);
            interface StringableLike {}
            \class_alias('Humbug\StringableLike', 'StringableLike', \false);

            PHP,
        expectedRecordedClasses: [
            ['StringableLike', 'Humbug\StringableLike'],
            ['PhpTokens', 'Humbug\PhpTokens'],
        ],
    ),

    'Declaration of classes and interfaces extending or implementing ones declared after them' => SpecWithConfig::create(
        spec: <<<'PHP'
            <?php

            class Frame extends Window {}
            abstract class Window implements ObjectInterface {}
            interface Component extends FrameInterface, ObjectInterface {}
            interface FrameInterface {}
            interface ObjectInterface {}

            ----
            <?php

            namespace Humbug;

            class Frame extends \Humbug\Window {}
            \class_alias('Humbug\Frame', 'Frame', \false);
            abstract class Window implements \Humbug\ObjectInterface {}
            \class_alias('Humbug\Window', 'Window', \false);
            interface Component extends \Humbug\FrameInterface, \Humbug\ObjectInterface {}
            \class_alias('Humbug\Component', 'Component', \false);
            interface FrameInterface {}
            \class_alias('Humbug\FrameInterface', 'FrameInterface', \false);
            interface ObjectInterface {}
            \class_alias('Humbug\ObjectInterface', 'ObjectInterface', \false);

            PHP,
        expectedRecordedClasses: [
            ['Frame', 'Humbug\Frame'],
            ['Window', 'Humbug\Window'],
            ['Component', 'Humbug\Component'],
            ['FrameInterface', 'Humbug\FrameInterface'],
            ['ObjectInterface', 'Humbug\ObjectInterface'],
        ],
    ),
];
