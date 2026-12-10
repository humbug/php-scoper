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
        title: 'Declaration with attributes',
    ),

    'Declaration of a class with a FQ attribute in a namespace' => <<<'PHP'
        <?php

        namespace PhpScoper\Command;

        #[\PhpScoper\Attribute\AsCommand(name: "main")]
        class MainCommand {}

        ----
        <?php

        namespace Humbug\PhpScoper\Command;

        #[\Humbug\PhpScoper\Attribute\AsCommand(name: "main")]
        class MainCommand {}

        PHP,

    'Declaration of a class with an attribute imported with a use statement in a namespace' => <<<'PHP'
        <?php

        namespace PhpScoper\Command;

        use PhpScoper\Attribute\AsCommand;

        #[AsCommand(name: "main")]
        class MainCommand {}

        ----
        <?php

        namespace Humbug\PhpScoper\Command;

        use Humbug\PhpScoper\Attribute\AsCommand;

        #[AsCommand(name: "main")]
        class MainCommand {}

        PHP,

    'Declaration of a method with the internal Deprecated attribute' => <<<'PHP'
        <?php

        namespace PhpScoper\Command;

        class PhpVersion
        {
            #[\Deprecated(
                message: "use PhpVersion::getVersion() instead",
                since: "8.4",
            )]
            public function getPhpVersion(): string
            {
                return $this->getVersion();
            }

            public function getVersion(): string
            {
                return '8.4';
            }
        }

        ----
        <?php

        namespace Humbug\PhpScoper\Command;

        class PhpVersion
        {
            #[\Deprecated(
                message: "use PhpVersion::getVersion() instead",
                since: "8.4",
            )]
            public function getPhpVersion(): string
            {
                return $this->getVersion();
            }

            public function getVersion(): string
            {
                return '8.4';
            }
        }

        PHP,

    // https://wiki.php.net/rfc/marking_return_value_as_important
    // https://wiki.php.net/rfc/override_properties
    // https://wiki.php.net/rfc/delayedtargetvalidation_attribute
    'Declaration with internal attributes added in PHP 8.5' => <<<'PHP'
        <?php

        namespace Acme;

        use NoDiscard;

        #[\NoDiscard]
        function compute(): int { return 1; }

        #[NoDiscard('use the result')]
        function other(): int { return 1; }

        final class Child extends ParentClass
        {
            #[\Override]
            public string $name = 'child';

            #[\DelayedTargetValidation]
            #[\Override]
            public function run(): void {}
        }

        #[\Deprecated]
        trait Legacy {}

        ----
        <?php

        namespace Humbug\Acme;

        use NoDiscard;

        #[\NoDiscard]
        function compute(): int { return 1; }

        #[NoDiscard('use the result')]
        function other(): int { return 1; }

        final class Child extends ParentClass
        {
            #[\Override]
            public string $name = 'child';

            #[\DelayedTargetValidation]
            #[\Override]
            public function run(): void {}
        }

        #[\Deprecated]
        trait Legacy {}

        PHP,

    // https://wiki.php.net/rfc/override_constants
    'Declaration of class constants and enum cases with the internal Override attribute (PHP 8.6)' => <<<'PHP'
        <?php

        namespace Acme;

        use Override;

        interface HasVersion
        {
            const VERSION = '1.0';
        }

        final class Foo implements HasVersion
        {
            #[\Override]
            public const VERSION = '2.0';

            #[Override]
            final public const string NAME = 'foo';
        }

        enum Suit: string implements HasCases
        {
            #[\Override]
            case Hearts = 'H';
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Override;

        interface HasVersion
        {
            const VERSION = '1.0';
        }

        final class Foo implements HasVersion
        {
            #[\Override]
            public const VERSION = '2.0';

            #[Override]
            final public const string NAME = 'foo';
        }

        enum Suit: string implements HasCases
        {
            #[\Override]
            case Hearts = 'H';
        }

        PHP,

    'Declaration with attributes in the global scope' => <<<'PHP'
        <?php

        #[Attribute(Attribute::TARGET_CLASS)]
        class Foo {}

        #[Foo, Bar\Baz]
        function f(#[SensitiveParameter] $a, #[Foo] $b) {}
        $c = #[Foo] fn () => 1;
        $d = #[Foo] static function () {};
        ----
        <?php

        namespace Humbug;

        #[\Attribute(\Attribute::TARGET_CLASS)]
        class Foo {}
        #[Foo, Bar\Baz]
        function f(#[\SensitiveParameter] $a, #[Foo] $b) {}
        $c = #[Foo] fn () => 1;
        $d = #[Foo] static function () {};

        PHP,

    'Declaration of a class with exposed, excluded and relative attributes in a namespace' => SpecWithConfig::create(
        exposeClasses: ['Lib\Exposed'],
        excludeClasses: ['Lib\Excluded'],
        spec: <<<'PHP'
            <?php

            namespace Acme;

            use Lib\Exposed;
            use Lib\Excluded;

            #[Exposed, Excluded, Local, \Attribute]
            class Foo {}
            ----
            <?php

            namespace Humbug\Acme;

            use Humbug\Lib\Exposed;
            use Lib\Excluded;

            #[Exposed, Excluded, Local, \Attribute]
            class Foo {}

            PHP,
    ),
];
