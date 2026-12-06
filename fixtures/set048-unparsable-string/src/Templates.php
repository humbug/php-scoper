<?php

declare(strict_types=1);

namespace Acme;

final class Templates
{
    public static function valid(): string
    {
        return <<<'PHP'
            <?php new \Acme\Greeter();
            PHP;
    }

    public static function broken(): string
    {
        // The missing closing parenthesis makes this code unparsable.
        return <<<'PHP'
            <?php new \Acme\Greeter(
            PHP;
    }

    public static function nested(): string
    {
        // The broken eval() call is in the PHP code of a nowdoc.
        return <<<'PHP'
            <?php

            eval('?><?php new \Acme\Greeter(');
            PHP;
    }

    public static function evaluate(): void
    {
        eval('?><?php new \Acme\Greeter();');
        eval('?><?php new \Acme\Greeter(');
    }
}
