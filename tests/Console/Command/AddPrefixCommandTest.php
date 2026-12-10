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

use Fidry\Console\Command\Command;
use Fidry\Console\Test\AppTester;
use Humbug\PhpScoper\Console\Application;
use Humbug\PhpScoper\Container;
use Humbug\PhpScoper\FileSystemTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use function Safe\file_get_contents;
use const DIRECTORY_SEPARATOR;

/**
 * @internal
 */
#[CoversClass(AddPrefixCommand::class)]
final class AddPrefixCommandTest extends FileSystemTestCase
{
    private const FIXTURE_PATH = __DIR__.'/../../../fixtures/set002/original';

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->application = new Application(
            container: new Container(),
            version: 'TestVersion',
            releaseDate: '28/01/2020',
            isAutoExitEnabled: false,
            areExceptionsCaught: false,
        );
    }

    public function test_it_accepts_the_same_input_as_the_scope_command(): void
    {
        $scopeConfiguration = $this->getCommand(ScopeCommand::class)->getConfiguration();
        $addPrefixConfiguration = $this->getCommand(AddPrefixCommand::class)->getConfiguration();

        self::assertSame('add-prefix', $addPrefixConfiguration->getName());
        self::assertSame(
            'Deprecated: use the "scope" command instead.',
            $addPrefixConfiguration->getDescription(),
        );
        self::assertEquals($scopeConfiguration->getArguments(), $addPrefixConfiguration->getArguments());
        self::assertEquals($scopeConfiguration->getOptions(), $addPrefixConfiguration->getOptions());
    }

    public function test_it_scopes_the_given_paths_and_warns_about_its_deprecation(): void
    {
        $scopeOutputDir = $this->tmp.DIRECTORY_SEPARATOR.'scope';
        $addPrefixOutputDir = $this->tmp.DIRECTORY_SEPARATOR.'add-prefix';
        $deprecationMessage = '[WARNING] The command "add-prefix" is deprecated.';

        $scopeDisplay = $this->runCommand('scope', $scopeOutputDir);
        $addPrefixDisplay = $this->runCommand('add-prefix', $addPrefixOutputDir);

        self::assertStringNotContainsString($deprecationMessage, $scopeDisplay);
        self::assertStringContainsString($deprecationMessage, $addPrefixDisplay);
        self::assertSame(
            file_get_contents($scopeOutputDir.DIRECTORY_SEPARATOR.'file.php'),
            file_get_contents($addPrefixOutputDir.DIRECTORY_SEPARATOR.'file.php'),
        );
    }

    private function runCommand(string $name, string $outputDir): string
    {
        $appTester = AppTester::fromConsoleApp($this->application);

        $appTester->run(
            [
                $name,
                '--prefix' => 'MyPrefix',
                'paths' => [self::FIXTURE_PATH],
                '--output-dir' => $outputDir,
                '--no-interaction' => null,
                '--no-config' => null,
            ],
            ['decorated' => false],
        );

        self::assertSame(0, $appTester->getStatusCode());

        return $appTester->getDisplay(true);
    }

    /**
     * @template T of Command
     *
     * @param class-string<T> $commandClassName
     *
     * @return T
     */
    private function getCommand(string $commandClassName): Command
    {
        foreach ($this->application->getCommands() as $command) {
            if ($command instanceof $commandClassName) {
                return $command;
            }
        }

        self::fail('Expected the command to be registered.');
    }
}
