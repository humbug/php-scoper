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

namespace Humbug\PhpScoper\Bridge\Symfony\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\ScopingContextFactory;
use Humbug\PhpScoper\RecordingLogger;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;
use function str_replace;

/**
 * @internal
 */
#[CoversClass(SymfonyCodeTemplatePatcher::class)]
final class SymfonyCodeTemplatePatcherTest extends TestCase
{
    private const PHP_DUMPER = 'vendor/symfony/dependency-injection/Dumper/PhpDumper.php';
    private const CONTENTS = <<<'PHP'
        <?php

        $code = 'use Symfony\Component\DependencyInjection\Container;';

        PHP;
    private const PATCHED_CONTENTS = <<<'PHP'
        <?php

        $code = 'use Humbug\Symfony\Component\DependencyInjection\Container;';

        PHP;

    /**
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_symfony_names_of_the_code_templates(
        string $filePath,
        string $prefix,
        SymbolsConfiguration $symbolsConfiguration,
        string $contents,
        string $expected,
        array $expectedWarnings,
    ): void {
        $logger = new RecordingLogger();
        $context = ScopingContextFactory::create($symbolsConfiguration, $logger);

        $actual = (new SymfonyCodeTemplatePatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'PhpDumper heredoc' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Symfony\Component\DependencyInjection\Argument\RewindableGenerator;
                use Symfony\Component\DependencyInjection\ContainerInterface;
                use Symfony\Component\DependencyInjection\Container;
                use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use Symfony\Component\DependencyInjection\Exception\LogicException;
                use Symfony\Component\DependencyInjection\Exception\RuntimeException;
                use Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expected' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Humbug\Symfony\Component\DependencyInjection\Argument\RewindableGenerator;
                use Humbug\Symfony\Component\DependencyInjection\ContainerInterface;
                use Humbug\Symfony\Component\DependencyInjection\Container;
                use Humbug\Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\LogicException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\RuntimeException;
                use Humbug\Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expectedWarnings' => [],
        ];

        yield 'PhpDumper heredoc with escaped namespace separators' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Symfony\\Component\\DependencyInjection\\Argument\\RewindableGenerator;
                use Symfony\\Component\\DependencyInjection\\ContainerInterface;
                use Symfony\\Component\\DependencyInjection\\Container;
                use Symfony\\Component\\DependencyInjection\\Exception\\InvalidArgumentException;
                use Symfony\\Component\\DependencyInjection\\Exception\\LogicException;
                use Symfony\\Component\\DependencyInjection\\Exception\\RuntimeException;
                use Symfony\\Component\\DependencyInjection\\ParameterBag\\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expected' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Humbug\\Symfony\\Component\\DependencyInjection\\Argument\\RewindableGenerator;
                use Humbug\\Symfony\\Component\\DependencyInjection\\ContainerInterface;
                use Humbug\\Symfony\\Component\\DependencyInjection\\Container;
                use Humbug\\Symfony\\Component\\DependencyInjection\\Exception\\InvalidArgumentException;
                use Humbug\\Symfony\\Component\\DependencyInjection\\Exception\\LogicException;
                use Humbug\\Symfony\\Component\\DependencyInjection\\Exception\\RuntimeException;
                use Humbug\\Symfony\\Component\\DependencyInjection\\ParameterBag\\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expectedWarnings' => [],
        ];

        yield 'PhpDumper heredoc already prefixed' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Humbug\Symfony\Component\DependencyInjection\Argument\RewindableGenerator;
                use Humbug\Symfony\Component\DependencyInjection\ContainerInterface;
                use Humbug\Symfony\Component\DependencyInjection\Container;
                use Humbug\Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\LogicException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\RuntimeException;
                use Humbug\Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expected' => <<<'PHP'
                <?php

                    private function startClass(string $class, string $baseClass, string $baseClassWithNamespace): string
                    {
                        $namespaceLine = !$this->asFiles && $this->namespace ? "\nnamespace {$this->namespace};\n" : '';

                        $code = <<<EOF
                <?php
                $namespaceLine
                use Humbug\Symfony\Component\DependencyInjection\Argument\RewindableGenerator;
                use Humbug\Symfony\Component\DependencyInjection\ContainerInterface;
                use Humbug\Symfony\Component\DependencyInjection\Container;
                use Humbug\Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\LogicException;
                use Humbug\Symfony\Component\DependencyInjection\Exception\RuntimeException;
                use Humbug\Symfony\Component\DependencyInjection\ParameterBag\FrozenParameterBag;

                /*{$this->docStar}
                 * This class has been auto-generated
                 * by the Symfony Dependency Injection Component.
                 *
                 * @final since Symfony 3.3
                 */
                class $class extends $baseClass
                {
                    private \$parameters;
                    private \$targetDirs = array();

                    /*{$this->docStar}
                     * @internal but protected for BC on cache:clear
                     */
                    protected \$privates = array();

                    public function __construct()
                    {

                EOF;
                PHP,
            'expectedWarnings' => [
                'Could not find the Symfony class names to prefix in the code templates of "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated from them may use unprefixed Symfony class names.',
            ],
        ];

        yield 'heredoc with a prefix that contains an escape sequence' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Acme\nested',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $fileTemplate = <<<EOF
                    <?php

                    use Symfony\Component\DependencyInjection\ContainerInterface;

                    /*{$this->docStar}
                     * @internal
                     */

                    EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $fileTemplate = <<<EOF
                    <?php

                    use Acme\\nested\Symfony\Component\DependencyInjection\ContainerInterface;

                    /*{$this->docStar}
                     * @internal
                     */

                    EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'nowdoc with a prefix that contains an escape sequence' => [
            'filePath' => 'vendor/symfony/var-exporter/ProxyHelper.php',
            'prefix' => 'Acme\nested',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $code = <<<'EOPHP'
                    {
                        use \Symfony\Component\VarExporter\LazyGhostTrait;
                    }
                    EOPHP;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = <<<'EOPHP'
                    {
                        use \Acme\nested\Symfony\Component\VarExporter\LazyGhostTrait;
                    }
                    EOPHP;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'heredoc with interpolated variables' => [
            'filePath' => 'vendor/symfony/var-exporter/ProxyHelper.php',
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                return <<<EOPHP
                    {$attributes}{$modifiers}class {$class->name} extends \\{$parent} implements \\{$interfaces}
                    {
                        use \Symfony\Component\VarExporter\Internal\LazyDecoratorTrait;
                    }
                    EOPHP;

                PHP,
            'expected' => <<<'PHP'
                <?php

                return <<<EOPHP
                    {$attributes}{$modifiers}class {$class->name} extends \\{$parent} implements \\{$interfaces}
                    {
                        use \\Humbug\Symfony\Component\VarExporter\Internal\LazyDecoratorTrait;
                    }
                    EOPHP;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'strings with a prefix that contains an escape sequence, around a nowdoc' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Acme\nested',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $before = "new Symfony\Component\DependencyInjection\Container({$id})";
                $name = 'Symfony\Component\DependencyInjection\Container';
                $code = <<<'EOF'
                    new Symfony\Component\DependencyInjection\Container();
                    EOF;
                $after = "new Symfony\Component\DependencyInjection\Container({$id})";

                PHP,
            'expected' => <<<'PHP'
                <?php

                $before = "new Acme\\nested\Symfony\Component\DependencyInjection\Container({$id})";
                $name = 'Acme\\nested\Symfony\Component\DependencyInjection\Container';
                $code = <<<'EOF'
                    new Acme\nested\Symfony\Component\DependencyInjection\Container();
                    EOF;
                $after = "new Acme\\nested\Symfony\Component\DependencyInjection\Container({$id})";

                PHP,
            'expectedWarnings' => [],
        ];

        foreach (['vendor_prefix', 'nette', 'x41b', 'Acme\x41b'] as $prefix) {
            $escapedPrefix = str_replace('\\', '\\\\', $prefix);

            yield 'fully-qualified names with the prefix '.$prefix => [
                'filePath' => 'vendor/symfony/var-exporter/ProxyHelper.php',
                'prefix' => $prefix,
                'symbolsConfiguration' => SymbolsConfiguration::create(),
                'contents' => <<<'PHP'
                    <?php

                    $heredoc = <<<EOPHP
                        class_exists(\Symfony\Component\VarExporter\Internal\Hydrator::class);
                        EOPHP;
                    $nowdoc = <<<'EOPHP'
                        class_exists(\Symfony\Component\VarExporter\Internal\Hydrator::class);
                        EOPHP;
                    $singleQuoted = 'class_exists(\Symfony\Component\VarExporter\Internal\Hydrator::class);';
                    $doubleQuoted = "class_exists(\Symfony\Component\VarExporter\Internal\Hydrator::class);";
                    $interpolated = "{$before}\Symfony\Component\VarExporter\Internal\Hydrator{$after}";

                    PHP,
                'expected' => <<<PHP
                    <?php

                    \$heredoc = <<<EOPHP
                        class_exists(\\\\{$escapedPrefix}\\Symfony\\Component\\VarExporter\\Internal\\Hydrator::class);
                        EOPHP;
                    \$nowdoc = <<<'EOPHP'
                        class_exists(\\{$prefix}\\Symfony\\Component\\VarExporter\\Internal\\Hydrator::class);
                        EOPHP;
                    \$singleQuoted = 'class_exists(\\\\{$escapedPrefix}\\Symfony\\Component\\VarExporter\\Internal\\Hydrator::class);';
                    \$doubleQuoted = "class_exists(\\\\{$escapedPrefix}\\Symfony\\Component\\VarExporter\\Internal\\Hydrator::class);";
                    \$interpolated = "{\$before}\\\\{$escapedPrefix}\\Symfony\\Component\\VarExporter\\Internal\\Hydrator{\$after}";

                    PHP,
                'expectedWarnings' => [],
            ];
        }

        yield 'name in an excluded namespace' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Symfony\Component\DependencyInjection']),
            ),
            'contents' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Symfony\Component\DependencyInjection\Container;
                    use Symfony\Component\VarExporter\LazyObjectInterface;
                    EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Symfony\Component\DependencyInjection\Container;
                    use Humbug\Symfony\Component\VarExporter\LazyObjectInterface;
                    EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'name with escaped namespace separators in an excluded namespace' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Symfony\Component\DependencyInjection']),
            ),
            'contents' => <<<'PHP'
                <?php

                $code = "use Symfony\\Component\\DependencyInjection\\Container;";

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = "use Symfony\\Component\\DependencyInjection\\Container;";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'names of excluded and exposed classes' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Symfony\Component\DependencyInjection\ContainerInterface']),
                excludedClasses: SymbolRegistry::create(['Symfony\Component\DependencyInjection\Container']),
            ),
            'contents' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Symfony\Component\DependencyInjection\Container;
                    use Symfony\Component\DependencyInjection\ContainerInterface;
                    EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Symfony\Component\DependencyInjection\Container;
                    use Humbug\Symfony\Component\DependencyInjection\ContainerInterface;
                    EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'names that are not Symfony names' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                $names = [
                    'Symfony',
                    'Symfony Dependency Injection Component',
                    'MySymfony\Component\Foo',
                    'Acme\Symfony\Component\Foo',
                    'Symfony_Component_Foo',
                ];

                PHP,
            'expected' => <<<'PHP'
                <?php

                $names = [
                    'Symfony',
                    'Symfony Dependency Injection Component',
                    'MySymfony\Component\Foo',
                    'Acme\Symfony\Component\Foo',
                    'Symfony_Component_Foo',
                ];

                PHP,
            'expectedWarnings' => [
                'Could not find the Symfony class names to prefix in the code templates of "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated from them may use unprefixed Symfony class names.',
            ],
        ];

        yield 'names outside of strings' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'symbolsConfiguration' => SymbolsConfiguration::create(),
            'contents' => <<<'PHP'
                <?php

                namespace Symfony\Component\DependencyInjection\Dumper;

                use Symfony\Component\DependencyInjection\Container;

                // Dumps a Symfony\Component\DependencyInjection\Container.
                $class = Symfony\Component\DependencyInjection\Container::class;

                PHP,
            'expected' => <<<'PHP'
                <?php

                namespace Symfony\Component\DependencyInjection\Dumper;

                use Symfony\Component\DependencyInjection\Container;

                // Dumps a Symfony\Component\DependencyInjection\Container.
                $class = Symfony\Component\DependencyInjection\Container::class;

                PHP,
            'expectedWarnings' => [
                'Could not find the Symfony class names to prefix in the code templates of "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated from them may use unprefixed Symfony class names.',
            ],
        ];
    }

    #[DataProvider('filePathProvider')]
    public function test_it_patches_the_files_of_the_split_packages_and_of_the_monorepo(
        string $filePath,
        string $expected,
    ): void {
        $actual = (new SymfonyCodeTemplatePatcher())->__invoke(
            $filePath,
            'Humbug',
            self::CONTENTS,
            ScopingContextFactory::create(),
        );

        self::assertSame($expected, $actual);
    }

    public static function filePathProvider(): iterable
    {
        yield 'PhpDumper, relative to the vendor directory' => [
            'filePath' => 'symfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'PhpDumper in the monorepo' => [
            'filePath' => 'src/Symfony/Component/DependencyInjection/Dumper/PhpDumper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'PhpDumper in the monorepo installed as symfony/symfony' => [
            'filePath' => 'vendor/symfony/symfony/src/Symfony/Component/DependencyInjection/Dumper/PhpDumper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'PhpDumper, Windows path' => [
            'filePath' => 'C:\path\to\project\vendor\symfony\dependency-injection\Dumper\PhpDumper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'ProxyHelper, absolute path' => [
            'filePath' => '/path/to/project/vendor/symfony/var-exporter/ProxyHelper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'ProxyHelper in the monorepo' => [
            'filePath' => 'src/Symfony/Component/VarExporter/ProxyHelper.php',
            'expected' => self::PATCHED_CONTENTS,
        ];

        yield 'path within the package only' => [
            'filePath' => 'Dumper/PhpDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'package without the vendor directory' => [
            'filePath' => 'dependency-injection/Dumper/PhpDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'component directory without the monorepo directory' => [
            'filePath' => 'DependencyInjection/Dumper/PhpDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'package of another vendor' => [
            'filePath' => 'vendor/acme/dependency-injection/Dumper/PhpDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'vendor name with a prefix' => [
            'filePath' => 'vendor/acmesymfony/dependency-injection/Dumper/PhpDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'other file of the package' => [
            'filePath' => 'vendor/symfony/dependency-injection/Dumper/XmlDumper.php',
            'expected' => self::CONTENTS,
        ];

        yield 'file name with a suffix' => [
            'filePath' => 'vendor/symfony/dependency-injection/Dumper/PhpDumper.php.dist',
            'expected' => self::CONTENTS,
        ];
    }
}
