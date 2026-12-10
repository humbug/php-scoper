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
        title: 'Internal symbols',
    ),

    'Internal classes, functions and constants used in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        // https://github.com/bobthecow/psysh/issues/581#issuecomment-560137900
        use ReflectionClassConstant;

        use function mb_str_split;
        use function password_algos;

        // https://github.com/humbug/php-scoper/issues/618
        use const STDIN;
        use const STDOUT;
        use const STDERR;
        // https://github.com/humbug/php-scoper/issues/618
        use const true;
        use const TRUE;
        use const null;
        use const NULL;

        mb_str_split();
        \mb_str_split();
        password_algos();
        \password_algos();

        echo STDIN;
        echo \STDIN;
        echo STDOUT;
        echo \STDOUT;
        echo STDERR;
        echo \STDERR;
        echo true;
        echo \true;
        echo TRUE;
        echo \TRUE;
        echo null;
        echo \null;
        echo NULL;
        echo \NULL;

        ----
        <?php

        namespace Humbug\Acme;

        // https://github.com/bobthecow/psysh/issues/581#issuecomment-560137900
        use ReflectionClassConstant;

        use function mb_str_split;
        use function password_algos;

        // https://github.com/humbug/php-scoper/issues/618
        use const STDIN;
        use const STDOUT;
        use const STDERR;
        // https://github.com/humbug/php-scoper/issues/618
        use const true;
        use const TRUE;
        use const null;
        use const NULL;

        mb_str_split();
        \mb_str_split();
        password_algos();
        \password_algos();

        echo STDIN;
        echo \STDIN;
        echo STDOUT;
        echo \STDOUT;
        echo STDERR;
        echo \STDERR;
        echo true;
        echo \true;
        echo \TRUE;
        echo \TRUE;
        echo null;
        echo \null;
        echo NULL;
        echo \NULL;

        PHP,

    'PCOV extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use function pcov\collect;

        use const pcov\all;

        collect();
        \pcov\collect();

        echo all;
        echo \pcov\all;

        ----
        <?php

        namespace Humbug\Acme;

        use function pcov\collect;

        use const pcov\all;

        collect();
        \pcov\collect();

        echo all;
        echo \pcov\all;

        PHP,

    'Symbols of the parallel extension' => <<<'PHP'
        <?php

        namespace Acme;

        use parallel\Channel;

        use function parallel\bootstrap;

        new Channel();
        new \parallel\Channel();

        bootstrap();
        \parallel\bootstrap();

        ----
        <?php

        namespace Humbug\Acme;

        use parallel\Channel;

        use function parallel\bootstrap;

        new Channel();
        new \parallel\Channel();

        bootstrap();
        \parallel\bootstrap();

        PHP,

    'Symbols of the php-crypto extension' => <<<'PHP'
        <?php

        namespace Acme;

        use Crypto\Cipher;

        new Cipher();
        new \Crypto\Cipher();

        ----
        <?php

        namespace Humbug\Acme;

        use Crypto\Cipher;

        new Cipher();
        new \Crypto\Cipher();

        PHP,

    'AMPHP UV extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use UV;

        use function ares_gethostbyname;
        use function uv_accept;

        new UV();
        new \UV();

        ares_gethostbyname();
        \ares_gethostbyname();
        uv_accept();
        \uv_accept();

        ----
        <?php

        namespace Humbug\Acme;

        use UV;

        use function ares_gethostbyname;
        use function uv_accept;

        new UV();
        new \UV();

        ares_gethostbyname();
        \ares_gethostbyname();
        uv_accept();
        \uv_accept();

        PHP,

    'Swoole extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use Swoole\Atomic;

        use function go;
        use function swoole_async_dns_lookup_coro;

        use const SWOOLE_ASYNC;

        new Atomic();
        new \Swoole\Atomic();
        go();
        \go();
        swoole_async_dns_lookup_coro();
        \swoole_async_dns_lookup_coro();
        echo SWOOLE_ASYNC;
        echo \SWOOLE_ASYNC;

        ----
        <?php

        namespace Humbug\Acme;

        use Swoole\Atomic;

        use function go;
        use function swoole_async_dns_lookup_coro;

        use const SWOOLE_ASYNC;

        new Atomic();
        new \Swoole\Atomic();
        go();
        \go();
        swoole_async_dns_lookup_coro();
        \swoole_async_dns_lookup_coro();
        echo SWOOLE_ASYNC;
        echo \SWOOLE_ASYNC;

        PHP,

    'Tideways extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use function tideways_xhprof_enable;

        use const TIDEWAYS_XHPROF_FLAGS_MEMORY;

        tideways_xhprof_enable();
        \tideways_xhprof_enable();
        echo TIDEWAYS_XHPROF_FLAGS_MEMORY;
        echo \TIDEWAYS_XHPROF_FLAGS_MEMORY;

        ----
        <?php

        namespace Humbug\Acme;

        use function tideways_xhprof_enable;

        use const TIDEWAYS_XHPROF_FLAGS_MEMORY;

        tideways_xhprof_enable();
        \tideways_xhprof_enable();
        echo TIDEWAYS_XHPROF_FLAGS_MEMORY;
        echo \TIDEWAYS_XHPROF_FLAGS_MEMORY;

        PHP,

    // https://github.com/humbug/php-scoper/issues/540
    'Xdebug extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use function xdebug_info;

        xdebug_info();
        \xdebug_info();

        ----
        <?php

        namespace Humbug\Acme;

        use function xdebug_info;

        xdebug_info();
        \xdebug_info();

        PHP,

    // https://youtrack.jetbrains.com/issue/WI-29503
    'MongoDB extension symbols' => <<<'PHP'
        <?php

        namespace Acme;

        use MongoWriteBatch;
        use MongoUpdateBatch;
        use MongoInsertBatch;
        use MongoDeleteBatch;

        use function bson_encode;
        use function bson_decode;

        use const MONGODB_VERSION;
        use const MONGODB_STABILITY;

        new MongoWriteBatch();
        new \MongoWriteBatch();
        new MongoUpdateBatch();
        new \MongoUpdateBatch();
        new MongoInsertBatch();
        new \MongoInsertBatch();
        new MongoDeleteBatch();
        new \MongoDeleteBatch();

        bson_encode();
        \bson_encode();
        bson_decode();
        \bson_decode();

        echo MONGODB_VERSION;
        echo \MONGODB_VERSION;
        echo MONGODB_STABILITY;
        echo \MONGODB_STABILITY;

        ----
        <?php

        namespace Humbug\Acme;

        use MongoWriteBatch;
        use MongoUpdateBatch;
        use MongoInsertBatch;
        use MongoDeleteBatch;

        use function bson_encode;
        use function bson_decode;

        use const MONGODB_VERSION;
        use const MONGODB_STABILITY;

        new MongoWriteBatch();
        new \MongoWriteBatch();
        new MongoUpdateBatch();
        new \MongoUpdateBatch();
        new MongoInsertBatch();
        new \MongoInsertBatch();
        new MongoDeleteBatch();
        new \MongoDeleteBatch();

        bson_encode();
        \bson_encode();
        bson_decode();
        \bson_decode();

        echo MONGODB_VERSION;
        echo \MONGODB_VERSION;
        echo MONGODB_STABILITY;
        echo \MONGODB_STABILITY;

        PHP,

    'Internal symbols added in PHP 8.4 and 8.5' => <<<'PHP'
        <?php

        namespace Acme;

        use Dom\HTMLDocument;
        use Uri\Rfc3986\Uri;
        use function array_find;

        $a = array_first($items);
        $b = \array_last($items);
        $c = new Uri('https://example.com');
        $d = new \Uri\WhatWg\Url('https://example.com');
        $e = array_find($items, fn ($v) => $v);
        $f = HTMLDocument::createEmpty();
        $g = \mb_trim(' x ');
        $h = new \Pdo\Sqlite('sqlite::memory:');

        ----
        <?php

        namespace Humbug\Acme;

        use Dom\HTMLDocument;
        use Uri\Rfc3986\Uri;
        use function array_find;

        $a = array_first($items);
        $b = \array_last($items);
        $c = new Uri('https://example.com');
        $d = new \Uri\WhatWg\Url('https://example.com');
        $e = array_find($items, fn ($v) => $v);
        $f = HTMLDocument::createEmpty();
        $g = \mb_trim(' x ');
        $h = new \Pdo\Sqlite('sqlite::memory:');

        PHP,

    'Internal symbols added in PHP 8.6' => <<<'PHP'
        <?php

        namespace Acme;

        use Time\Duration;
        use Io\Poll\Context;
        use function clamp;

        $a = clamp($v, 0, 10);
        $b = \clamp($v, 0, 10);
        $c = new Duration(seconds: 5);
        $d = new \Time\Duration(seconds: 5);
        $e = \SortDirection::Ascending;
        $f = new Context();
        $g = \Io\Poll\Event::Read;
        $h = grapheme_strrev('abc');

        try {
        } catch (\Time\TimeException|\Io\IoException|\StreamException $exception) {
        }

        ----
        <?php

        namespace Humbug\Acme;

        use Time\Duration;
        use Io\Poll\Context;
        use function clamp;

        $a = clamp($v, 0, 10);
        $b = \clamp($v, 0, 10);
        $c = new Duration(seconds: 5);
        $d = new \Time\Duration(seconds: 5);
        $e = \SortDirection::Ascending;
        $f = new Context();
        $g = \Io\Poll\Event::Read;
        $h = grapheme_strrev('abc');

        try {
        } catch (\Time\TimeException|\Io\IoException|\StreamException $exception) {
        }

        PHP,

    // https://github.com/humbug/php-scoper/issues/618
    'TRUE anti-regression test' => <<<'PHP'
        <?php

        namespace SebastianBergmann\Template;

        class Template {
            public function setVar(array $values, bool $merge = true): void {}
            public function setVarAlias(array $values, bool $merge = TRUE): void {}
        }
        ----
        <?php

        namespace Humbug\SebastianBergmann\Template;

        class Template {
            public function setVar(array $values, bool $merge = true): void {}
            public function setVarAlias(array $values, bool $merge = TRUE): void {}
        }

        PHP,

    // https://github.com/humbug/php-scoper/issues/618
    'NULL anti-regression test' => <<<'PHP'
        <?php

        namespace SebastianBergmann\Template;

        class Template {
            public function setVar(array $values, ?bool $merge = null): void {}
            public function setVarAlias(array $values, ?bool $merge = NULL): void {}
        }
        ----
        <?php

        namespace Humbug\SebastianBergmann\Template;

        class Template {
            public function setVar(array $values, ?bool $merge = null): void {}
            public function setVarAlias(array $values, ?bool $merge = NULL): void {}
        }

        PHP,

    'Null as values of constants, variables, function parameters and properties in the global scope' => <<<'PHP'
        <?php

        const LOWERCASE_NULL = null;
        const UPPERCASE_NULL = null;

        $lowerCaseNull = null;
        $upperCaseNull = null;

        function foo($lowerCaseNull = null, $upperCaseNull = NULL) {}

        class X {
            var $lowerCaseNull = null;
            var $upperCaseNull = NULL;
        }

        ----
        <?php

        namespace Humbug;

        const LOWERCASE_NULL = null;
        const UPPERCASE_NULL = null;
        $lowerCaseNull = null;
        $upperCaseNull = null;
        function foo($lowerCaseNull = null, $upperCaseNull = NULL) {}
        class X {
            var $lowerCaseNull = null;
            var $upperCaseNull = NULL;
        }

        PHP,

    'Internal symbols written with a different case in the global scope' => <<<'PHP'
        <?php

        echo PHP_EOL;
        echo php_eol;
        STRLEN('a');
        new datetime();
        new \DATETIME();

        ----
        <?php

        namespace Humbug;

        echo \PHP_EOL;
        echo \Humbug\php_eol;
        \STRLEN('a');
        new \datetime();
        new \DATETIME();

        PHP,

    'Internal symbols written with a different case in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use DATETIME;
        use function STRLEN;
        use const php_eol;

        echo php_eol;
        echo \php_eol;
        \STRLEN('a');
        new \datetime();
        new DateTime();

        ----
        <?php

        namespace Humbug\Acme;

        use DATETIME;
        use function STRLEN;
        use const Humbug\php_eol;

        echo php_eol;
        echo \Humbug\php_eol;
        \STRLEN('a');
        new \datetime();
        new DateTime();

        PHP,
];
