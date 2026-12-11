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
        title: 'Date format strings',
    ),

    'Date format strings in the global scope' => <<<'PHP'
        <?php

        const ISO8601_BASIC = 'Ymd\THis\Z';

        new Foo('d\H\Z');
        new DateTime('d\H\Z');
        new DateTimeImmutable('d\H\Z');
        date_create('d\H\Z');
        date_create_immutable('d\H\Z');
        date('d\H\Z');
        gmdate('d\H\Z');

        DateTime::createFromFormat('d\H\Z', '15\Feb\2009');
        DateTimeImmutable::createFromFormat('d\H\Z', '15\Feb\2009');
        date_create_from_format('d\H\Z', '15\Feb\2009');
        date_create_immutable_from_format('d\H\Z', '15\Feb\2009');
        date_parse_from_format('d\H\Z', '15\Feb\2009');

        (new DateTime('now'))->format('d\H\Z');
        date_format(new DateTime('now'), 'd\H\Z');

        ----
        <?php

        namespace Humbug;

        const ISO8601_BASIC = 'Humbug\Ymd\THis\Z';
        new Foo('Humbug\d\H\Z');
        new \DateTime('d\H\Z');
        new \DateTimeImmutable('d\H\Z');
        \date_create('d\H\Z');
        \date_create_immutable('d\H\Z');
        \date('d\H\Z');
        \gmdate('d\H\Z');
        \DateTime::createFromFormat('d\H\Z', '15\Feb\2009');
        \DateTimeImmutable::createFromFormat('d\H\Z', '15\Feb\2009');
        \date_create_from_format('d\H\Z', '15\Feb\2009');
        \date_create_immutable_from_format('d\H\Z', '15\Feb\2009');
        \date_parse_from_format('d\H\Z', '15\Feb\2009');
        (new \DateTime('now'))->format('Humbug\d\H\Z');
        \date_format(new \DateTime('now'), 'd\H\Z');

        PHP,

    'Date format strings in a namespace' => <<<'PHP'
        <?php

        namespace Acme;

        use DateTime;
        use DateTimeImmutable;

        const ISO8601_BASIC = 'Ymd\THis\Z';

        new Foo('d\H\Z');
        new DateTime('d\H\Z');
        new DateTimeImmutable('d\H\Z');
        date_create('d\H\Z');
        date_create_immutable('d\H\Z');
        date('d\H\Z');
        gmdate('d\H\Z');

        DateTime::createFromFormat('d\H\Z', '15\Feb\2009');
        DateTimeImmutable::createFromFormat('d\H\Z', '15\Feb\2009');
        date_create_from_format('d\H\Z', '15\Feb\2009');
        date_create_immutable_from_format('d\H\Z', '15\Feb\2009');
        date_parse_from_format('d\H\Z', '15\Feb\2009');

        (new DateTime('now'))->format('d\H\Z');
        date_format(new DateTime('now'), 'd\H\Z');

        ----
        <?php

        namespace Humbug\Acme;

        use DateTime;
        use DateTimeImmutable;

        const ISO8601_BASIC = 'Humbug\Ymd\THis\Z';

        new Foo('Humbug\d\H\Z');
        new DateTime('d\H\Z');
        new DateTimeImmutable('d\H\Z');
        date_create('d\H\Z');
        date_create_immutable('d\H\Z');
        date('d\H\Z');
        gmdate('d\H\Z');

        DateTime::createFromFormat('d\H\Z', '15\Feb\2009');
        DateTimeImmutable::createFromFormat('d\H\Z', '15\Feb\2009');
        date_create_from_format('d\H\Z', '15\Feb\2009');
        date_create_immutable_from_format('d\H\Z', '15\Feb\2009');
        date_parse_from_format('d\H\Z', '15\Feb\2009');

        (new DateTime('now'))->format('Humbug\d\H\Z');
        date_format(new DateTime('now'), 'd\H\Z');

        PHP,
];
