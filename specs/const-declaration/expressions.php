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

// https://wiki.php.net/rfc/closures_in_const_expr
// https://wiki.php.net/rfc/fcc_in_const_expr
return [
    'meta' => new Meta(
        title: 'Closures, first-class callables and casts in constant expressions (PHP 8.5)',
        phpVersionUsed: 80_500,
    ),

    'Declaration of constants with closures, first-class callables and casts in the global scope' => <<<'PHP'
        <?php

        const CHECK = static function (string $v): bool { return Validator::check($v) && \X\other($v); };
        const STRLEN = strlen(...);
        const LOCAL = local(...);
        const FQ = \X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;

        ----
        <?php

        namespace Humbug;

        const CHECK = static function (string $v): bool { return Validator::check($v) && \Humbug\X\other($v); };
        const STRLEN = \strlen(...);
        const LOCAL = local(...);
        const FQ = \Humbug\X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;

        PHP,

    'Closures, first-class callables and casts in constant expressions in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Validator;
        use function X\validate;

        const CHECK = static function (string $v): bool { return Validator::check($v) && \X\other($v); };
        const STRLEN = strlen(...);
        const VALIDATE = validate(...);
        const LOCAL = local(...);
        const FQ = \X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;

        final class Rules
        {
            public const CHECK = static function (string $v): bool { return Validator::check($v); };
            public const FCC = validate(...);
            public const CAST = (string) \X\Limits::MAX;

            public \Closure $property = static function (): string { return Validator::class; };

            public function __construct(
                public \Closure $rule = static function (): string { return Validator::class; },
            ) {}
        }

        #[Rule(static function ($v) { return Validator::check($v); })]
        #[Rule(validate(...))]
        function f() {}

        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Validator;
        use function Humbug\X\validate;

        const CHECK = static function (string $v): bool { return Validator::check($v) && \Humbug\X\other($v); };
        const STRLEN = strlen(...);
        const VALIDATE = validate(...);
        const LOCAL = local(...);
        const FQ = \Humbug\X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;

        final class Rules
        {
            public const CHECK = static function (string $v): bool { return Validator::check($v); };
            public const FCC = validate(...);
            public const CAST = (string) \Humbug\X\Limits::MAX;

            public \Closure $property = static function (): string { return Validator::class; };

            public function __construct(
                public \Closure $rule = static function (): string { return Validator::class; },
            ) {}
        }

        #[Rule(static function ($v) { return Validator::check($v); })]
        #[Rule(validate(...))]
        function f() {}

        PHP,

    'Declaration of constants with closures, first-class callables and casts in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use X\Validator;
        use function X\validate;

        const CHECK = static function (string $v): bool { return Validator::check($v) && \X\other($v); };
        const STRLEN = strlen(...);
        const VALIDATE = validate(...);
        const LOCAL = local(...);
        const FQ = \X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;
        ----
        <?php

        namespace Humbug\Acme;

        use Humbug\X\Validator;
        use function Humbug\X\validate;

        const CHECK = static function (string $v): bool { return Validator::check($v) && \Humbug\X\other($v); };
        const STRLEN = strlen(...);
        const VALIDATE = validate(...);
        const LOCAL = local(...);
        const FQ = \Humbug\X\other(...);
        const STATIC_FCC = Validator::check(...);
        const CAST = (int) Validator::MAX;

        PHP,
];
