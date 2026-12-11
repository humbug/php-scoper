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

use Humbug\PhpScoper\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_column;

/**
 * @internal
 */
#[CoversClass(SymfonyCodeTemplatePatcher::class)]
#[CoversClass(SymfonyFile::class)]
final class SymfonyCodeTemplatePatcherTest extends TestCase
{
    private const PHP_DUMPER = 'vendor/symfony/dependency-injection/Dumper/PhpDumper.php';

    /**
     * @param list<string> $excludedNamespaces
     * @param list<string> $excludedNamespaceRegexes
     * @param list<string> $excludedClasses
     * @param list<string> $exposedClasses
     * @param list<string> $expectedWarnings
     */
    #[DataProvider('fileProvider')]
    public function test_it_prefixes_the_symfony_names_of_the_code_symfony_generates_or_inspects(
        string $filePath,
        string $prefix,
        array $excludedNamespaces,
        string $contents,
        string $expected,
        array $expectedWarnings,
        array $excludedNamespaceRegexes = [],
        array $excludedClasses = [],
        array $exposedClasses = [],
    ): void {
        $logger = new RecordingLogger();
        $context = SymfonyPatcherContextFactory::create(
            $excludedNamespaces,
            $logger,
            $excludedNamespaceRegexes,
            $excludedClasses,
            $exposedClasses,
        );

        $actual = (new SymfonyCodeTemplatePatcher())->__invoke($filePath, $prefix, $contents, $context);

        self::assertSame($expected, $actual);
        self::assertSame($expectedWarnings, array_column($logger->records, 1));
    }

    public static function fileProvider(): iterable
    {
        yield 'PhpDumper heredoc' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
            'expectedWarnings' => [],
        ];

        yield 'heredoc with a prefix that contains an escape sequence' => [
            'filePath' => 'vendor/symfony/translation/Translator.php',
            'prefix' => 'Acme\nested',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $content = \sprintf(<<<EOF
                    <?php

                    use Symfony\Component\Translation\MessageCatalogue;

                    \$catalogue = new MessageCatalogue('%s', %s);

                    EOF, $locale, $messages);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $content = \sprintf(<<<EOF
                    <?php

                    use Acme\\nested\Symfony\Component\Translation\MessageCatalogue;

                    \$catalogue = new MessageCatalogue('%s', %s);

                    EOF, $locale, $messages);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'nowdoc with a prefix that contains an escape sequence' => [
            'filePath' => 'vendor/symfony/var-exporter/ProxyHelper.php',
            'prefix' => 'Acme\nested',
            'excludedNamespaces' => [],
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
            'excludedNamespaces' => [],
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
                        use \Humbug\Symfony\Component\VarExporter\Internal\LazyDecoratorTrait;
                    }
                    EOPHP;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'single-quoted namespace' => [
            'filePath' => 'vendor/symfony/framework-bundle/Resources/config/validator.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $container->services()
                    ->load('Symfony\Component\Validator\Constraints\\', $validatorsDir.'/*Validator.php');

                PHP,
            'expected' => <<<'PHP'
                <?php

                $container->services()
                    ->load('Humbug\Scoped\Symfony\Component\Validator\Constraints\\', $validatorsDir.'/*Validator.php');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'single-quoted namespace with escaped namespace separators' => [
            'filePath' => 'vendor/symfony/error-handler/DebugClassLoader.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $isSymfony = \str_starts_with($className, 'Symfony\\');

                PHP,
            'expected' => <<<'PHP'
                <?php

                $isSymfony = \str_starts_with($className, 'Humbug\\Scoped\\Symfony\\');

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'single-quoted namespace with a leading namespace separator' => [
            'filePath' => 'vendor/symfony/validator/Mapping/Loader/AbstractLoader.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                public const DEFAULT_NAMESPACE = '\\Symfony\\Component\\Validator\\Constraints\\';

                PHP,
            'expected' => <<<'PHP'
                <?php

                public const DEFAULT_NAMESPACE = '\\Humbug\\Scoped\\Symfony\\Component\\Validator\\Constraints\\';

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'double-quoted name with a prefix that contains an escape sequence' => [
            'filePath' => 'vendor/symfony/http-kernel/HttpKernelBrowser.php',
            'prefix' => 'Acme\nested',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $code = "new Symfony\Component\HttpKernel\Kernel()";
                $escapedCode = "new Symfony\\Component\\HttpKernel\\Kernel()";

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = "new Acme\\nested\Symfony\Component\HttpKernel\Kernel()";
                $escapedCode = "new Acme\\nested\\Symfony\\Component\\HttpKernel\\Kernel()";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'strings with a prefix that contains an escape sequence, around a nowdoc' => [
            'filePath' => 'vendor/symfony/http-kernel/HttpKernelBrowser.php',
            'prefix' => 'Acme\nested',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $before = "new Symfony\Component\HttpKernel\Kernel({$env})";
                $binary = b'Symfony\Component\HttpKernel\Kernel';
                $code = <<<'EOF'
                    new Symfony\Component\HttpKernel\Kernel();
                    EOF;
                $after = "new Symfony\Component\HttpKernel\Kernel({$env})";

                PHP,
            'expected' => <<<'PHP'
                <?php

                $before = "new Acme\\nested\Symfony\Component\HttpKernel\Kernel({$env})";
                $binary = b'Acme\nested\Symfony\Component\HttpKernel\Kernel';
                $code = <<<'EOF'
                    new Acme\nested\Symfony\Component\HttpKernel\Kernel();
                    EOF;
                $after = "new Acme\\nested\Symfony\Component\HttpKernel\Kernel({$env})";

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'serialized class name' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (\strpos($serialized, 'O:62:"Humbug\Scoped\Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:67:"Humbug\Scoped\Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                ) {
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'serialized class name in a regular expression' => [
            'filePath' => 'vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'prefix' => 'Acme\nested',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:36:"Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:48:"Acme\\\\nested\\\\Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'name in an excluded namespace' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => ['Symfony\Component\DependencyInjection'],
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
            'excludedNamespaces' => ['Symfony\Component\DependencyInjection'],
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

        yield 'serialized class name in an excluded namespace' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => ['Symfony'],
            'contents' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'names with the DependencyInjection namespace excluded by a regex' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55);
                $loader = 'Symfony\Component\DependencyInjection\Loader\FileLoader';
                $namespace = 'Symfony\Component\DependencyInjection\\';

                PHP,
            'expected' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55);
                $loader = 'Humbug\Symfony\Component\DependencyInjection\Loader\FileLoader';
                $namespace = 'Symfony\Component\DependencyInjection\\';

                PHP,
            'expectedWarnings' => [],
            'excludedNamespaceRegexes' => ['/^Symfony\\\Component\\\DependencyInjection$/'],
        ];

        yield 'namespace declaration excluded by a regex' => [
            'filePath' => 'vendor/symfony/dependency-injection/Compiler/PhpConfigReferenceDumpPass.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                const REFERENCE_TEMPLATE = <<<'TEMPLATE'
                    namespace Symfony\Component\Routing\Loader\Configurator;

                    use Symfony\Component\Config\Loader\ParamConfigurator as Param;
                    TEMPLATE;

                PHP,
            'expected' => <<<'PHP'
                <?php

                const REFERENCE_TEMPLATE = <<<'TEMPLATE'
                    namespace Symfony\Component\Routing\Loader\Configurator;

                    use Humbug\Symfony\Component\Config\Loader\ParamConfigurator as Param;
                    TEMPLATE;

                PHP,
            'expectedWarnings' => [],
            'excludedNamespaceRegexes' => ['/^Symfony\\\Component\\\Routing\\\Loader\\\Configurator$/'],
        ];

        yield 'names of excluded classes' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                    || \strpos($serialized, 'O:49:"Symfony\Component\DependencyInjection\Reference"', 55)
                ) {
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (\strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55)
                    || \strpos($serialized, 'O:53:"Symfony\Component\DependencyInjection\ChildDefinition"', 55)
                    || \strpos($serialized, 'O:56:"Humbug\Symfony\Component\DependencyInjection\Reference"', 55)
                ) {
                }

                PHP,
            'expectedWarnings' => [],
            'excludedClasses' => [
                'Symfony\Component\DependencyInjection\Definition',
                'Symfony\Component\DependencyInjection\ChildDefinition',
            ],
        ];

        yield 'names of exposed classes' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/FileLoader.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:48:"Symfony\Component\DependencyInjection\Definition"', 55);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $isDefinition = \strpos($serialized, 'O:55:"Humbug\Symfony\Component\DependencyInjection\Definition"', 55);

                PHP,
            'expectedWarnings' => [],
            'exposedClasses' => ['Symfony\Component\DependencyInjection\Definition'],
        ];

        yield 'ExpressionLanguage Node' => [
            'filePath' => 'vendor/symfony/expression-language/Node/Node.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $repr = [str_replace('Symfony\Component\ExpressionLanguage\Node\\', '', static::class).'('.implode(', ', $attributes)];

                PHP,
            'expected' => <<<'PHP'
                <?php

                $repr = [str_replace('Humbug\Scoped\Symfony\Component\ExpressionLanguage\Node\\', '', static::class).'('.implode(', ', $attributes)];

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SecurityBundle MainConfiguration' => [
            'filePath' => 'vendor/symfony/security-bundle/DependencyInjection/MainConfiguration.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                ->arrayNode('required_badges')
                    ->then(static function ($requiredBadges) {
                        $fqcn = 'Symfony\Component\Security\Http\Authenticator\Passport\Badge\\'.$requiredBadge;
                    });

                PHP,
            'expected' => <<<'PHP'
                <?php

                ->arrayNode('required_badges')
                    ->then(static function ($requiredBadges) {
                        $fqcn = 'Humbug\Scoped\Symfony\Component\Security\Http\Authenticator\Passport\Badge\\'.$requiredBadge;
                    });

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'SecurityBundle MainConfiguration without required badges' => [
            'filePath' => 'vendor/symfony/security-bundle/DependencyInjection/MainConfiguration.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $rootNode->children()->scalarNode('access_denied_url')->end();

                PHP,
            'expected' => <<<'PHP'
                <?php

                $rootNode->children()->scalarNode('access_denied_url')->end();

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Messenger PhpSerializer with the envelope class name excluded' => [
            'filePath' => 'vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => ['Symfony\Component\Messenger'],
            'contents' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:36:"Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:36:"Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Messenger PhpSerializer without the serialized envelope (Symfony 6.4)' => [
            'filePath' => 'vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $envelope = \unserialize($contents);

                PHP,
            'expected' => <<<'PHP'
                <?php

                $envelope = \unserialize($contents);

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'Messenger PhpSerializer without a recognizable serialized envelope' => [
            'filePath' => 'vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:36:"'.\preg_quote(Envelope::class, '/').'":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:36:"'.\preg_quote(Envelope::class, '/').'":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expectedWarnings' => [
                'Could not find the Symfony class names to prefix in "vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php". The code generated or inspected by this file may use unprefixed Symfony class names.',
            ],
        ];

        yield 'DependencyInjection PhpFileLoader without config builders (Symfony 8.2)' => [
            'filePath' => 'vendor/symfony/dependency-injection/Loader/PhpFileLoader.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $this->container->setParameter('.container.known_envs', \array_keys($knownEnvs));

                PHP,
            'expected' => <<<'PHP'
                <?php

                $this->container->setParameter('.container.known_envs', \array_keys($knownEnvs));

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'names that are not Symfony names' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
                'Could not find the Symfony class names to prefix in "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated or inspected by this file may use unprefixed Symfony class names.',
            ],
        ];

        yield 'heredoc already prefixed with a prefix that contains a namespace separator' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Humbug\\Scoped\Symfony\Component\DependencyInjection\ContainerInterface;
                    EOF;

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = <<<EOF
                    use Humbug\\Scoped\Symfony\Component\DependencyInjection\ContainerInterface;
                    EOF;

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'regular expression already prefixed with a prefix that contains a namespace separator' => [
            'filePath' => 'vendor/symfony/messenger/Transport/Serialization/PhpSerializer.php',
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:50:"Humbug\\\\Scoped\\\\Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expected' => <<<'PHP'
                <?php

                if (!\preg_match('/^O:50:"Humbug\\\\Scoped\\\\Symfony\\\\Component\\\\Messenger\\\\Envelope":(\d+):\{/', $body, $m)) {
                    return null;
                }

                PHP,
            'expectedWarnings' => [],
        ];

        yield 'prefixed names that are not Symfony names' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug\Scoped',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $names = [
                    'Humbug\Scoped\App\Kernel',
                    'Humbug\Scoped\MySymfony\Component\Foo',
                    'Humbug\Scoped\Symfony',
                ];

                PHP,
            'expected' => <<<'PHP'
                <?php

                $names = [
                    'Humbug\Scoped\App\Kernel',
                    'Humbug\Scoped\MySymfony\Component\Foo',
                    'Humbug\Scoped\Symfony',
                ];

                PHP,
            'expectedWarnings' => [
                'Could not find the Symfony class names to prefix in "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated or inspected by this file may use unprefixed Symfony class names.',
            ],
        ];

        yield 'names outside of strings' => [
            'filePath' => self::PHP_DUMPER,
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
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
                'Could not find the Symfony class names to prefix in "vendor/symfony/dependency-injection/Dumper/PhpDumper.php". The code generated or inspected by this file may use unprefixed Symfony class names.',
            ],
        ];

        yield 'unsupported file' => [
            'filePath' => 'vendor/symfony/dependency-injection/Dumper/XmlDumper.php',
            'prefix' => 'Humbug',
            'excludedNamespaces' => [],
            'contents' => <<<'PHP'
                <?php

                $code = 'use Symfony\Component\DependencyInjection\Container;';

                PHP,
            'expected' => <<<'PHP'
                <?php

                $code = 'use Symfony\Component\DependencyInjection\Container;';

                PHP,
            'expectedWarnings' => [],
        ];
    }
}
