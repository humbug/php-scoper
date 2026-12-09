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

namespace Humbug\PhpScoper\Console\Command;

use Fidry\Console\ExitCode;
use Fidry\Console\Test\AppTester;
use Humbug\PhpScoper\Console\Application;
use Humbug\PhpScoper\Console\AppTesterAbilities;
use Humbug\PhpScoper\Console\AppTesterTestCase;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\FileSystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;

/**
 * @internal
 */
#[Group('integration')]
#[CoversNothing]
final class InitCommandIntegrationTest extends FileSystemTestCase implements AppTesterTestCase
{
    use AppTesterAbilities;

    protected function setUp(): void
    {
        parent::setUp();

        $application = new Application(
            container: new Container(),
            version: 'TestVersion',
            releaseDate: '28/01/2020',
            isAutoExitEnabled: false,
            areExceptionsCaught: false,
        );

        $this->appTester = AppTester::fromConsoleApp($application);
    }

    public function test_it_asks_its_questions_on_stderr(): void
    {
        $this->appTester->setInputs(['no']);
        $this->appTester->run(
            ['init'],
            [
                'interactive' => true,
                'capture_stderr_separately' => true,
                'decorated' => false,
            ],
        );

        $this->assertExpectedSeparateOutputs(
            expectedOutput: '',
            expectedErrorOutput: <<<'TEXT'

                [PHP-Scoper configuration generate] Welcome!

                 No configuration file found. Do you want to create one? (yes/no) [yes]:
                 >
                Skipping configuration file generator.

                TEXT,
            expectedStatusCode: ExitCode::SUCCESS,
        );
        self::assertFileDoesNotExist('scoper.inc.php');
    }
}
