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

namespace Console\Command;

use Fidry\Console\ExitCode;
use Fidry\Console\Test\AppTester;
use Fidry\Console\Test\OutputAssertions;
use Humbug\PhpScoper\Console\Application;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\FileSystemTestCase;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use function Safe\file_put_contents;
use function Safe\preg_replace;
use function Safe\realpath;
use function sprintf;
use function var_export;

/**
 * @internal
 */
#[Group('integration')]
#[CoversNothing]
class AddInspectCommandIntegrationTest extends FileSystemTestCase
{
    private const FIXTURE_PATH = __DIR__.'/../../../fixtures/set002/original';

    private AppTester $appTester;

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

    public function test_it_shows_the_scoped_content_of_the_file_given(): void
    {
        $input = [
            'inspect',
            '--prefix' => 'MyPrefix',
            'file-path' => self::FIXTURE_PATH.'/file.php',
            '--no-interaction' => null,
            '--no-config' => null,
        ];

        $this->appTester->run($input);

        OutputAssertions::assertSameOutput(
            <<<'PHP'

                Scoped contents:

                """
                <?php

                declare(strict_types=1);

                namespace MyPrefix\MyNamespace;

                """

                Symbol Recorder:

                """
                Humbug\PhpScoper\Symbol\SymbolRecorder {#140
                  -recordedFunctions: []
                  -recordedClasses: []
                  -recordedFunctionSignatures: []
                }

                """

                PHP,
            ExitCode::SUCCESS,
            $this->appTester,
            self::normalizeSymbolRecorderReference(...),
        );
    }

    public function test_it_shows_the_raw_scoped_content_of_the_file_given_in_quiet_mode(): void
    {
        $input = [
            'inspect',
            '--prefix' => 'MyPrefix',
            'file-path' => self::FIXTURE_PATH.'/file.php',
            '--no-interaction' => null,
            '--no-config' => null,
            '--quiet' => null,
        ];

        $this->appTester->run($input);

        OutputAssertions::assertSameOutput(
            <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace MyPrefix\MyNamespace;


                PHP,
            ExitCode::SUCCESS,
            $this->appTester,
        );
    }

    public function test_it_prints_the_configuration_loading_details_on_stderr(): void
    {
        $input = [
            'inspect',
            '--prefix' => 'MyPrefix',
            'file-path' => self::FIXTURE_PATH.'/file.php',
            '--no-interaction' => null,
            '--no-config' => null,
            '-vvv' => null,
        ];

        $this->appTester->run($input, [
            'capture_stderr_separately' => true,
            'decorated' => false,
        ]);

        OutputAssertions::assertSameSeparateOutputs(
            <<<'PHP'

                Scoped contents:

                """
                <?php

                declare(strict_types=1);

                namespace MyPrefix\MyNamespace;

                """

                Symbol Recorder:

                """
                Humbug\PhpScoper\Symbol\SymbolRecorder {#140
                  -recordedFunctions: []
                  -recordedClasses: []
                  -recordedFunctionSignatures: []
                }

                """

                PHP,
            "Loading without configuration file.\n",
            ExitCode::SUCCESS,
            $this->appTester,
            self::normalizeSymbolRecorderReference(...),
        );
    }

    public function test_it_does_not_generate_a_configuration_file_when_not_interactive(): void
    {
        $input = [
            'inspect',
            '--prefix' => 'MyPrefix',
            'file-path' => self::FIXTURE_PATH.'/file.php',
            '--no-interaction' => null,
        ];

        $this->appTester->run($input, [
            'capture_stderr_separately' => true,
            'decorated' => false,
        ]);

        OutputAssertions::assertSameSeparateOutputs(
            <<<'PHP'

                Scoped contents:

                """
                <?php

                declare(strict_types=1);

                namespace MyPrefix\MyNamespace;

                """

                Symbol Recorder:

                """
                Humbug\PhpScoper\Symbol\SymbolRecorder {#140
                  -recordedFunctions: []
                  -recordedClasses: []
                  -recordedFunctionSignatures: []
                }

                """

                PHP,
            '',
            ExitCode::SUCCESS,
            $this->appTester,
            self::normalizeSymbolRecorderReference(...),
        );
        self::assertFileDoesNotExist('scoper.inc.php');
    }

    public function test_it_reports_an_excluded_file_on_stderr(): void
    {
        $filePath = realpath(self::FIXTURE_PATH.'/file.php');

        file_put_contents(
            'scoper.inc.php',
            sprintf(
                '<?php return [\'exclude-files\' => [%s]];',
                var_export($filePath, true),
            ),
        );

        $input = [
            'inspect',
            '--prefix' => 'MyPrefix',
            'file-path' => $filePath,
            '--no-interaction' => null,
        ];

        $this->appTester->run($input, [
            'capture_stderr_separately' => true,
            'decorated' => false,
        ]);

        OutputAssertions::assertSameSeparateOutputs(
            "\n",
            "The file was ignored as part of the excluded files.\n",
            ExitCode::SUCCESS,
            $this->appTester,
        );
    }

    private static function normalizeSymbolRecorderReference(string $output): string
    {
        return preg_replace(
            '/ \{#\d+/',
            ' {#140',
            $output,
        );
    }
}
