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

namespace Humbug\PhpScoper\Bridge\Symfony\Scoper;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Scoper\Scoper;
use Humbug\PhpScoper\Symbol\NamespaceRegistry;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflectorFactory;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Humbug\PhpScoper\Symbol\SymbolRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use function str_repeat;
use function strlen;
use function substr;

/**
 * @internal
 */
#[CoversClass(YamlScoper::class)]
#[CoversClass(YamlLexer::class)]
#[CoversClass(ClassNamePrefixer::class)]
#[CoversClass(TextView::class)]
class YamlScoperTest extends TestCase
{
    use ProphecyTrait;

    /**
     * @var ObjectProphecy<Scoper>
     */
    private ObjectProphecy $decoratedScoperProphecy;

    private Scoper $decoratedScoper;

    protected function setUp(): void
    {
        $this->decoratedScoperProphecy = $this->prophesize(Scoper::class);
        $this->decoratedScoper = $this->decoratedScoperProphecy->reveal();
    }

    #[DataProvider('provideYamlFilesExtensions')]
    public function test_it_can_scope_yaml_files(string $file, bool $scoped): void
    {
        $prefix = 'Humbug';

        $contents = '';

        if (false === $scoped) {
            $this->decoratedScoperProphecy
                ->scope(Argument::cetera())
                ->willReturn($expected = 'scoped by decorated scoper');
            $scopedCount = 1;
        } else {
            $expected = $contents;
            $scopedCount = 0;
        }

        $scoper = new YamlScoper(
            $this->decoratedScoper,
            $prefix,
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
        );

        $actual = $scoper->scope($file, $contents);

        self::assertSame($expected, $actual);

        $this->decoratedScoperProphecy
            ->scope(Argument::cetera())
            ->shouldHaveBeenCalledTimes($scopedCount);
    }

    public static function provideYamlFilesExtensions(): iterable
    {
        yield ['file.yaml', true];
        yield ['file.yml', true];
        yield ['file.YAML', true];
        yield ['file.YML', true];
        yield ['file.yam', false];
        yield ['file.aml', false];
        yield ['file', false];
    }

    #[DataProvider('provideYamlFiles')]
    #[DataProvider('provideKnownLimitations')]
    public function test_it_scopes_yaml_files(
        string $contents,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
    ): void {
        $scoper = new YamlScoper(
            $this->decoratedScoper,
            'Humbug',
            (new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createWithPhpStormStubs()))
                ->create($symbolsConfiguration),
        );

        $actual = $scoper->scope('file.yaml', $contents);

        self::assertSame($expected, $actual);

        $this->decoratedScoperProphecy
            ->scope(Argument::cetera())
            ->shouldHaveBeenCalledTimes(0);
    }

    public static function provideYamlFiles(): iterable
    {
        yield 'empty' => [
            '',
            SymbolsConfiguration::create(),
            '',
        ];

        yield 'not quoted service definitions' => [
            <<<'YAML'
                services:
                    Symfony\Component\Console\Style\SymfonyStyle: ~
                    Symfony\Component\Console\Input\InputInterface:
                        alias: 'Symfony\Component\Console\Input\ArgvInput'
                    Symfony\Component\Console\Output\OutputInterface: '@Symfony\Component\Console\Output\ConsoleOutput'
                    1\2: ~
                    Service2:
                        class: 1\2
                    Service3:
                        alias: 1\2
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Symfony\Component\Console\Style\SymfonyStyle: ~
                    Humbug\Symfony\Component\Console\Input\InputInterface:
                        alias: 'Humbug\Symfony\Component\Console\Input\ArgvInput'
                    Humbug\Symfony\Component\Console\Output\OutputInterface: '@Humbug\Symfony\Component\Console\Output\ConsoleOutput'
                    1\2: ~
                    Service2:
                        class: 1\2
                    Service3:
                        alias: 1\2
                YAML,
        ];

        yield 'not quoted service definitions with excluded namespace' => [
            <<<'YAML'
                services:
                    Symfony\Component\Console\Style\SymfonyStyle: ~
                    Symfony\Component\Console\Input\InputInterface:
                        alias: 'Symfony\Component\Console\Input\ArgvInput'
                    Symfony\Component\Finder\Output\OutputInterface: '@Symfony\Component\Console\Output\ConsoleOutput'
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Symfony\Component\Console'],
                ),
            ),
            <<<'YAML'
                services:
                    Symfony\Component\Console\Style\SymfonyStyle: ~
                    Symfony\Component\Console\Input\InputInterface:
                        alias: 'Symfony\Component\Console\Input\ArgvInput'
                    Humbug\Symfony\Component\Finder\Output\OutputInterface: '@Symfony\Component\Console\Output\ConsoleOutput'
                YAML,
        ];

        yield 'quoted service definitions' => [
            <<<'YAML'
                services:
                    "Symfony\\Component\\Console\\Style\\SymfonyStyle": ~
                    "Symfony\\Component\\Console\\Input\\InputInterface":
                        alias: "Symfony\\Component\\Console\\Input\\ArgvInput"
                    "Symfony\\Component\\Console\\Output\\OutputInterface": "@Symfony\\Component\\Console\\Output\\ConsoleOutput"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    "Humbug\\Symfony\\Component\\Console\\Style\\SymfonyStyle": ~
                    "Humbug\\Symfony\\Component\\Console\\Input\\InputInterface":
                        alias: "Humbug\\Symfony\\Component\\Console\\Input\\ArgvInput"
                    "Humbug\\Symfony\\Component\\Console\\Output\\OutputInterface": "@Humbug\\Symfony\\Component\\Console\\Output\\ConsoleOutput"
                YAML,
        ];

        yield 'quoted service definitions with default config' => [
            <<<'YAML'
                services:
                    "Symfony\\Component\\Console\\Style\\SymfonyStyle": ~
                    "Symfony\\Component\\Console\\Input\\InputInterface": '@Symfony\Component\Console\Style\SymfonyStyle'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    "Humbug\\Symfony\\Component\\Console\\Style\\SymfonyStyle": ~
                    "Humbug\\Symfony\\Component\\Console\\Input\\InputInterface": '@Humbug\Symfony\Component\Console\Style\SymfonyStyle'
                YAML,
        ];

        yield 'PSR-4 service locator' => [
            <<<'YAML'
                services:
                    Acme\Controller\:
                        resource: "../src"

                    Bar\Controller\:
                        resource: "../src"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Controller\:
                        resource: "../src"

                    Humbug\Bar\Controller\:
                        resource: "../src"
                YAML,
        ];

        yield 'PSR-4 service locator with excluded namespace' => [
            <<<'YAML'
                services:
                    Acme\Controller\:
                        resource: "../src"

                    Bar\Controller\:
                        resource: "../src"
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme\Controller'],
                ),
            ),
            <<<'YAML'
                services:
                    Acme\Controller\:
                        resource: "../src"

                    Humbug\Bar\Controller\:
                        resource: "../src"
                YAML,
        ];

        yield 'service as alias' => [
            <<<'YAML'
                services:
                    Acme\Foo: '@Acme\Foo\Bar'
                    Acme\Foo: '@Acme\Bar\Acme\Foo'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo: '@Humbug\Acme\Foo\Bar'
                    Humbug\Acme\Foo: '@Humbug\Acme\Bar\Acme\Foo'
                YAML,
        ];

        yield 'service as alias with excluded namespace' => [
            <<<'YAML'
                services:
                    Acme\Foo\X: '@Acme\Foo\Bar'
                    Acme\Bar: '@Acme\Bar\Acme\Foo'
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme\Foo'],
                ),
            ),
            <<<'YAML'
                services:
                    Acme\Foo\X: '@Acme\Foo\Bar'
                    Humbug\Acme\Bar: '@Humbug\Acme\Bar\Acme\Foo'
                YAML,
        ];

        yield 'service with class-name as argument with short-argument notation' => [
            <<<'YAML'
                services:
                    Acme\Foo:
                        - '@Acme\Bar'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo:
                        - '@Humbug\Acme\Bar'
                YAML,
        ];

        yield 'service with class-name as argument with short-argument notation with excluded namespace' => [
            <<<'YAML'
                services:
                    Acme\Foo\X:
                        - '@Acme\Foo\Y'

                    Acme\Bar\X:
                        - '@Acme\Bar\Y'
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme\Foo'],
                ),
            ),
            <<<'YAML'
                services:
                    Acme\Foo\X:
                        - '@Acme\Foo\Y'

                    Humbug\Acme\Bar\X:
                        - '@Humbug\Acme\Bar\Y'
                YAML,
        ];

        yield 'service with class alias key, class as argument and class in tag attribute' => [
            <<<'YAML'
                services:
                    foo:
                        class: 'Acme\Foo'
                        arguments:
                            - '@Acme\Bar'
                        tags:
                            - { name: my_tag, id: 'Acme\Baz' }
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    foo:
                        class: 'Humbug\Acme\Foo'
                        arguments:
                            - '@Humbug\Acme\Bar'
                        tags:
                            - { name: my_tag, id: 'Humbug\Acme\Baz' }
                YAML,
        ];

        yield 'service with class alias key, class as argument and class in tag attribute with excluded namespace' => [
            <<<'YAML'
                services:
                    foo:
                        class: 'Acme\Foo\X'
                        arguments:
                            - '@Acme\Foo\Y'
                        tags:
                            - { name: my_tag, id: 'Acme\Foo\Z' }

                    bar:
                        class: 'Acme\Bar\X'
                        arguments:
                            - '@Acme\Bar\Y'
                        tags:
                            - { name: my_tag, id: 'Acme\Bar\Z' }
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme\Foo'],
                ),
            ),
            <<<'YAML'
                services:
                    foo:
                        class: 'Acme\Foo\X'
                        arguments:
                            - '@Acme\Foo\Y'
                        tags:
                            - { name: my_tag, id: 'Acme\Foo\Z' }

                    bar:
                        class: 'Humbug\Acme\Bar\X'
                        arguments:
                            - '@Humbug\Acme\Bar\Y'
                        tags:
                            - { name: my_tag, id: 'Humbug\Acme\Bar\Z' }
                YAML,
        ];

        yield [
            <<<'YAML'
                services:
                    Acme\Foo:
                        - '@Acme\Bar'
                YAML,
            SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Acme\Foo']),
            ),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo:
                        - '@Humbug\Acme\Bar'
                YAML,
        ];

        yield [
            <<<'YAML'
                services:
                    Foo:
                        - '@Acme\Bar'

                    Closure: ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Foo:
                        - '@Humbug\Acme\Bar'

                    Closure: ~
                YAML,
        ];

        yield [
            <<<'YAML'
                services:
                    Acme\Foo:
                        - '@Acme\Bar'
                    Emca\Foo:
                        - '@Emca\Bar'
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme'],
                ),
            ),
            <<<'YAML'
                services:
                    Acme\Foo:
                        - '@Acme\Bar'
                    Humbug\Emca\Foo:
                        - '@Humbug\Emca\Bar'
                YAML,
        ];

        yield 'symfony skeleton example' => [
            <<<'YAML'
                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices/configuration.html#application-related-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.
                        public: false       # Allows optimizing the container by removing unused services; this also means
                                            # fetching services directly from the container via $container->get() won't work.
                                            # The best practice is to be explicit about your dependencies anyway.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    App\:
                        resource: '../src/*'
                        exclude: '../src/{DependencyInjection,Entity,Migrations,Tests,Kernel.php}'

                    # controllers are imported separately to make sure services can be injected
                    # as action arguments even if you don't extend any base controller class
                    App\Controller\:
                        resource: '../src/Controller'
                        tags: ['controller.service_arguments']

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices/configuration.html#application-related-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.
                        public: false       # Allows optimizing the container by removing unused services; this also means
                                            # fetching services directly from the container via $container->get() won't work.
                                            # The best practice is to be explicit about your dependencies anyway.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    Humbug\App\:
                        resource: '../src/*'
                        exclude: '../src/{DependencyInjection,Entity,Migrations,Tests,Kernel.php}'

                    # controllers are imported separately to make sure services can be injected
                    # as action arguments even if you don't extend any base controller class
                    Humbug\App\Controller\:
                        resource: '../src/Controller'
                        tags: ['controller.service_arguments']

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
        ];

        yield 'class-like name already prefixed with a service locator of the same namespace' => [
            <<<'YAML'
                services:
                    Acme\Foo: ~
                    Acme\:
                        resource: '../src/*'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo: ~
                    Humbug\Acme\:
                        resource: '../src/*'
                YAML,
        ];

        yield 'class-like name contained in a previous class-like name' => [
            <<<'YAML'
                services:
                    Acme\Foo\Bar: ~
                    Foo\Bar: ~
                    Acme\FooBar: ~
                    Acme\Foo: ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo\Bar: ~
                    Humbug\Foo\Bar: ~
                    Humbug\Acme\FooBar: ~
                    Humbug\Acme\Foo: ~
                YAML,
        ];

        yield 'service definition keys' => [
            <<<'YAML'
                services:
                    app.foo:
                        class: App\Foo
                        parent: App\AbstractFoo
                        decorates: App\DecoratedFoo
                        decoration_inner_name: App\Foo.inner
                        alias: App\FooAlias
                        arguments: ['@App\Bar', 'App\Baz']
                        properties:
                            bar: '@App\Bar'
                        file: '%kernel.project_dir%/src/foo.php'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    app.foo:
                        class: Humbug\App\Foo
                        parent: Humbug\App\AbstractFoo
                        decorates: Humbug\App\DecoratedFoo
                        decoration_inner_name: Humbug\App\Foo.inner
                        alias: Humbug\App\FooAlias
                        arguments: ['@Humbug\App\Bar', 'Humbug\App\Baz']
                        properties:
                            bar: '@Humbug\App\Bar'
                        file: '%kernel.project_dir%/src/foo.php'
                YAML,
        ];

        yield 'service ids in the plain, single-quoted and double-quoted styles' => [
            <<<'YAML'
                services:
                    App\Plain: ~
                    'App\SingleQuoted': ~
                    "App\\DoubleQuoted": ~
                    "\\App\\DoubleQuotedWithLeadingBackslash": ~
                    App\Alias: '@App\Plain'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Plain: ~
                    'Humbug\App\SingleQuoted': ~
                    "Humbug\\App\\DoubleQuoted": ~
                    "\\Humbug\\App\\DoubleQuotedWithLeadingBackslash": ~
                    Humbug\App\Alias: '@Humbug\App\Plain'
                YAML,
        ];

        yield 'service references' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments:
                            - '@App\Required'
                            - '@?App\Optional'
                            - '@!App\IgnoreOnUninitialized'
                            - '@>App\ServiceClosure'
                            - '@~App\LazyProxy'
                            - '@@App\EscapedAt'
                            - "@App\\DoubleQuoted"
                            - '@App\Decorated.inner'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments:
                            - '@Humbug\App\Required'
                            - '@?Humbug\App\Optional'
                            - '@!Humbug\App\IgnoreOnUninitialized'
                            - '@>Humbug\App\ServiceClosure'
                            - '@~Humbug\App\LazyProxy'
                            - '@@Humbug\App\EscapedAt'
                            - "@Humbug\\App\\DoubleQuoted"
                            - '@Humbug\App\Decorated.inner'
                YAML,
        ];

        yield 'factories and configurators' => [
            <<<'YAML'
                services:
                    app.array_with_service:
                        factory: ['@App\FooFactory', 'create']
                        configurator: ['@App\FooConfigurator', 'configure']
                    app.array_with_class:
                        factory: [App\FooFactory, create]
                        configurator: [App\FooConfigurator, configure]
                    app.static_method:
                        factory: 'App\FooFactory::create'
                        configurator: App\FooConfigurator::configure
                    app.invokable:
                        factory: '@App\InvokableFooFactory'
                        configurator: '@App\InvokableFooConfigurator'
                    app.function:
                        factory: App\create_foo
                    app.anonymous_factory:
                        factory: [!service { class: App\FooFactory }, create]
                    app.expression:
                        factory: '@=service("App\\FooFactory").create()'
                    app.from_callable:
                        class: App\FooInterface
                        from_callable: [!service { class: App\Foo }, 'bar']
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    app.array_with_service:
                        factory: ['@Humbug\App\FooFactory', 'create']
                        configurator: ['@Humbug\App\FooConfigurator', 'configure']
                    app.array_with_class:
                        factory: [Humbug\App\FooFactory, create]
                        configurator: [Humbug\App\FooConfigurator, configure]
                    app.static_method:
                        factory: 'Humbug\App\FooFactory::create'
                        configurator: Humbug\App\FooConfigurator::configure
                    app.invokable:
                        factory: '@Humbug\App\InvokableFooFactory'
                        configurator: '@Humbug\App\InvokableFooConfigurator'
                    app.function:
                        factory: Humbug\App\create_foo
                    app.anonymous_factory:
                        factory: [!service { class: Humbug\App\FooFactory }, create]
                    app.expression:
                        factory: '@=service("Humbug\\App\\FooFactory").create()'
                    app.from_callable:
                        class: Humbug\App\FooInterface
                        from_callable: [!service { class: Humbug\App\Foo }, 'bar']
                YAML,
        ];

        yield 'method calls' => [
            <<<'YAML'
                services:
                    App\Foo:
                        calls:
                            - setLogger: ['@App\Logger']
                            - [setMailer, ['@App\Mailer']]
                            - method: withClock
                              arguments: ['@App\Clock']
                              returns_clone: true
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        calls:
                            - setLogger: ['@Humbug\App\Logger']
                            - [setMailer, ['@Humbug\App\Mailer']]
                            - method: withClock
                              arguments: ['@Humbug\App\Clock']
                              returns_clone: true
                YAML,
        ];

        yield 'tags with attributes' => [
            <<<'YAML'
                services:
                    App\Foo:
                        tags:
                            - { name: messenger.message_handler, handles: App\Message\Foo }
                            - name: kernel.event_listener
                              event: App\Event\FooEvent
                            - app.tag_without_attributes
                            - app.tag_with_nested_attributes: { class: 'App\Bar' }
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        tags:
                            - { name: messenger.message_handler, handles: Humbug\App\Message\Foo }
                            - name: kernel.event_listener
                              event: Humbug\App\Event\FooEvent
                            - app.tag_without_attributes
                            - app.tag_with_nested_attributes: { class: 'Humbug\App\Bar' }
                YAML,
        ];

        yield 'YAML tags' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments:
                            - !service { class: App\Anonymous }
                            - !service
                                class: App\AnonymousBlock
                            - !tagged_iterator { tag: app.handler, exclude: [App\Handler\Excluded] }
                            - !tagged_locator { tag: app.handler, index_by: key, exclude: App\Handler\Excluded }
                            - !service_closure '@App\Bar'
                            - !closure '@App\Baz'
                            - !iterator ['@App\Bar', '@App\Baz']
                            - !service_locator { App\Bar: '@App\Bar' }
                            - !lazy_proxy { service: '@App\Bar', interface: App\BarInterface }
                            - !abstract 'defined in App\Kernel'
                            - !php/const App\Foo::BAR
                            - !php/const:App\Foo::BAR
                            - !php/const App\BAZ
                            - !php/const PHP_EOL
                            - !php/enum App\Suit::Hearts
                            - !php/enum App\Suit::Hearts->value
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments:
                            - !service { class: Humbug\App\Anonymous }
                            - !service
                                class: Humbug\App\AnonymousBlock
                            - !tagged_iterator { tag: app.handler, exclude: [Humbug\App\Handler\Excluded] }
                            - !tagged_locator { tag: app.handler, index_by: key, exclude: Humbug\App\Handler\Excluded }
                            - !service_closure '@Humbug\App\Bar'
                            - !closure '@Humbug\App\Baz'
                            - !iterator ['@Humbug\App\Bar', '@Humbug\App\Baz']
                            - !service_locator { Humbug\App\Bar: '@Humbug\App\Bar' }
                            - !lazy_proxy { service: '@Humbug\App\Bar', interface: Humbug\App\BarInterface }
                            - !abstract 'defined in Humbug\App\Kernel'
                            - !php/const Humbug\App\Foo::BAR
                            - !php/const:Humbug\App\Foo::BAR
                            - !php/const Humbug\App\BAZ
                            - !php/const PHP_EOL
                            - !php/enum Humbug\App\Suit::Hearts
                            - !php/enum Humbug\App\Suit::Hearts->value
                YAML,
        ];

        yield 'instanceof conditionals' => [
            <<<'YAML'
                services:
                    _instanceof:
                        App\HandlerInterface:
                            tags: ['app.handler']
                            calls:
                                - setLogger: ['@App\Logger']
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    _instanceof:
                        Humbug\App\HandlerInterface:
                            tags: ['app.handler']
                            calls:
                                - setLogger: ['@Humbug\App\Logger']
                YAML,
        ];

        yield 'bindings and named autowiring aliases' => [
            <<<'YAML'
                services:
                    _defaults:
                        bind:
                            App\LoggerInterface: '@App\Logger'
                            App\LoggerInterface $auditLogger: '@App\AuditLogger'
                            $mailer: '@App\Mailer'
                            iterable $handlers: !tagged_iterator app.handler
                            string $projectDir: '%kernel.project_dir%'

                    App\Foo:
                        bind:
                            'App\Clock $clock': '@App\FrozenClock'

                    App\LoggerInterface $auditLogger: '@App\AuditLogger'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    _defaults:
                        bind:
                            Humbug\App\LoggerInterface: '@Humbug\App\Logger'
                            Humbug\App\LoggerInterface $auditLogger: '@Humbug\App\AuditLogger'
                            $mailer: '@Humbug\App\Mailer'
                            iterable $handlers: !tagged_iterator app.handler
                            string $projectDir: '%kernel.project_dir%'

                    Humbug\App\Foo:
                        bind:
                            'Humbug\App\Clock $clock': '@Humbug\App\FrozenClock'

                    Humbug\App\LoggerInterface $auditLogger: '@Humbug\App\AuditLogger'
                YAML,
        ];

        yield 'PSR-4 prototypes' => [
            <<<'YAML'
                services:
                    App\:
                        resource: '../src/'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/{Entity,Kernel.php}'

                    app.domain:
                        namespace: App\Domain\
                        resource: '../src/Domain/'

                    "App\\Infrastructure\\":
                        resource: '../src/Infrastructure/'

                    \App\Legacy\:
                        resource: '../src/Legacy/'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\:
                        resource: '../src/'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/{Entity,Kernel.php}'

                    app.domain:
                        namespace: Humbug\App\Domain\
                        resource: '../src/Domain/'

                    "Humbug\\App\\Infrastructure\\":
                        resource: '../src/Infrastructure/'

                    \Humbug\App\Legacy\:
                        resource: '../src/Legacy/'
                YAML,
        ];

        yield 'environment specific configuration' => [
            <<<'YAML'
                when@dev:
                    services:
                        App\Debug\:
                            resource: '../src/Debug/'

                when@test:
                    services:
                        App\Clock: '@App\FrozenClock'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                when@dev:
                    services:
                        Humbug\App\Debug\:
                            resource: '../src/Debug/'

                when@test:
                    services:
                        Humbug\App\Clock: '@Humbug\App\FrozenClock'
                YAML,
        ];

        yield 'parameters and environment variables' => [
            <<<'YAML'
                parameters:
                    app.handler_class: App\Handler
                    app.handler_constant: !php/const App\Handler::NAME
                    app.suit: '%env(enum:App\Suit:APP_SUIT)%'
                    app.constant: '%env(const:App\Handler::NAME)%'
                    app.json: '%env(json:APP_JSON)%'

                services:
                    App\Handler:
                        class: '%app.handler_class%'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    app.handler_class: Humbug\App\Handler
                    app.handler_constant: !php/const Humbug\App\Handler::NAME
                    app.suit: '%env(enum:Humbug\App\Suit:APP_SUIT)%'
                    app.constant: '%env(const:Humbug\App\Handler::NAME)%'
                    app.json: '%env(json:APP_JSON)%'

                services:
                    Humbug\App\Handler:
                        class: '%app.handler_class%'
                YAML,
        ];

        yield 'expressions' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments:
                            - '@=service("App\\Mailer").getMailerMethod()'
                            - "@=service('App\\\\Mailer').getMailerMethod()"
                            - '@=constant("App\\Mailer::DEFAULT") ~ service("App\\Mailer").name'
                            - '@=service("app.mailer").name'
                            - '@=service("App\Mailer").getMailerMethod()'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments:
                            - '@=service("Humbug\\App\\Mailer").getMailerMethod()'
                            - "@=service('Humbug\\\\App\\\\Mailer').getMailerMethod()"
                            - '@=constant("Humbug\\App\\Mailer::DEFAULT") ~ service("Humbug\\App\\Mailer").name'
                            - '@=service("app.mailer").name'
                            - '@=service("Humbug\App\Mailer").getMailerMethod()'
                YAML,
        ];

        yield 'routes' => [
            <<<'YAML'
                index:
                    path: /
                    controller: App\Controller\DefaultController::index
                    condition: "service('App\\\\Routing\\\\Checker').check(request)"

                legacy:
                    path: /legacy
                    defaults:
                        _controller: 'App\Controller\LegacyController::index'

                invokable:
                    path: /invokable
                    controller: App\Controller\InvokableController

                controllers:
                    resource:
                        path: ../src/Controller/
                        namespace: App\Controller
                    type: attribute
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                index:
                    path: /
                    controller: Humbug\App\Controller\DefaultController::index
                    condition: "service('Humbug\\\\App\\\\Routing\\\\Checker').check(request)"

                legacy:
                    path: /legacy
                    defaults:
                        _controller: 'Humbug\App\Controller\LegacyController::index'

                invokable:
                    path: /invokable
                    controller: Humbug\App\Controller\InvokableController

                controllers:
                    resource:
                        path: ../src/Controller/
                        namespace: Humbug\App\Controller
                    type: attribute
                YAML,
        ];

        yield 'bundle configuration' => [
            <<<'YAML'
                framework:
                    messenger:
                        routing:
                            'App\Message\SendEmail': async
                            App\Message\Notification: [async, audit]

                doctrine:
                    orm:
                        resolve_target_entities:
                            App\Model\UserInterface: App\Entity\User
                        mappings:
                            App:
                                type: attribute
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'App\Entity'
                                alias: App

                security:
                    password_hashers:
                        App\Entity\User: 'auto'
                    providers:
                        app_user_provider:
                            entity:
                                class: App\Entity\User
                                property: email
                    firewalls:
                        main:
                            custom_authenticators: [App\Security\ApiAuthenticator]
                            entry_point: App\Security\ApiAuthenticator
                    access_control:
                        - { path: ^/admin, allow_if: "is_granted('ROLE_ADMIN') and service('App\\\\Security\\\\Voter').ok()" }
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                framework:
                    messenger:
                        routing:
                            'Humbug\App\Message\SendEmail': async
                            Humbug\App\Message\Notification: [async, audit]

                doctrine:
                    orm:
                        resolve_target_entities:
                            Humbug\App\Model\UserInterface: Humbug\App\Entity\User
                        mappings:
                            App:
                                type: attribute
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'Humbug\App\Entity'
                                alias: App

                security:
                    password_hashers:
                        Humbug\App\Entity\User: 'auto'
                    providers:
                        app_user_provider:
                            entity:
                                class: Humbug\App\Entity\User
                                property: email
                    firewalls:
                        main:
                            custom_authenticators: [Humbug\App\Security\ApiAuthenticator]
                            entry_point: Humbug\App\Security\ApiAuthenticator
                    access_control:
                        - { path: ^/admin, allow_if: "is_granted('ROLE_ADMIN') and service('Humbug\\\\App\\\\Security\\\\Voter').ok()" }
                YAML,
        ];

        yield 'comments' => [
            <<<'YAML'
                # App\Commented\Service: ~
                services:
                    App\Foo: ~ # App\Commented\InlineService
                    #App\Commented\Service: ~
                    App\Bar: 'App\Baz # App\InQuotes'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # App\Commented\Service: ~
                services:
                    Humbug\App\Foo: ~ # App\Commented\InlineService
                    #App\Commented\Service: ~
                    Humbug\App\Bar: 'Humbug\App\Baz # Humbug\App\InQuotes'
                YAML,
        ];

        yield 'multiline scalars' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments:
                            - |
                                App\Literal
                                # App\NotAComment
                            - >-
                                App\Folded
                                App\FoldedOnTheNextLine
                            - 'App\SingleQuoted
                                App\SingleQuotedOnTheNextLine'
                            - "App\\DoubleQuoted
                                App\\DoubleQuotedOnTheNextLine"
                            - App\Plain
                                App\PlainOnTheNextLine
                    App\Bar: ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments:
                            - |
                                Humbug\App\Literal
                                # Humbug\App\NotAComment
                            - >-
                                Humbug\App\Folded
                                Humbug\App\FoldedOnTheNextLine
                            - 'Humbug\App\SingleQuoted
                                Humbug\App\SingleQuotedOnTheNextLine'
                            - "Humbug\\App\\DoubleQuoted
                                Humbug\\App\\DoubleQuotedOnTheNextLine"
                            - Humbug\App\Plain
                                Humbug\App\PlainOnTheNextLine
                    Humbug\App\Bar: ~
                YAML,
        ];

        yield 'several documents' => [
            <<<'YAML'
                services:
                    App\Foo: ~
                ---
                services:
                    App\Bar: ~
                ...
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo: ~
                ---
                services:
                    Humbug\App\Bar: ~
                ...
                YAML,
        ];

        yield 'escape sequences of double-quoted scalars' => [
            <<<'YAML'
                messages:
                    newline: "Hello\nWorld"
                    tab: "Hello\tWorld"
                    escaped_names: "App\\Foo\nApp\\Bar\tApp\\Baz"
                    invalid_escape: "App\Foo"
                    escaped_slash: "\/App\\Foo"
                    symbol: "\u00a7App\\Foo"
                    space: "\u0020App\\Bar"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                messages:
                    newline: "Hello\nWorld"
                    tab: "Hello\tWorld"
                    escaped_names: "Humbug\\App\\Foo\nHumbug\\App\\Bar\tHumbug\\App\\Baz"
                    invalid_escape: "App\Foo"
                    escaped_slash: "\/App\\Foo"
                    symbol: "\u00a7App\\Foo"
                    space: "\u0020Humbug\\App\\Bar"
                YAML,
        ];

        yield 'text that is not a class-like name' => [
            <<<'YAML'
                parameters:
                    windows_path: 'C:\Users\App\Foo'
                    windows_relative_path: '..\src\App\Foo'
                    windows_dot_path: '.\App\Foo'
                    requirement: '\d+'
                    date_format: 'Y-m-d\TH:i:sP'
                    url: 'https://example.com/App\Foo'
                    dashed: 'some-App\Foo'
                    numbered: 1\2
                    variable: $App\Foo
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    windows_path: 'C:\Users\App\Foo'
                    windows_relative_path: '..\src\App\Foo'
                    windows_dot_path: '.\App\Foo'
                    requirement: '\d+'
                    date_format: 'Y-m-d\TH:i:sP'
                    url: 'https://example.com/App\Foo'
                    dashed: 'some-App\Foo'
                    numbered: 1\2
                    variable: $App\Foo
                YAML,
        ];

        yield 'class-like names next to punctuation' => [
            <<<'YAML'
                parameters:
                    sentence: 'Use App\Foo, App\Bar; or (App\Baz).'
                    service_locator_id: '.service_locator.abc.App\Foo'
                    event: 'kernel.controller_arguments.App\Attribute\Cache'
                    profiler: 'App\Foo->bar'
                    parameter: '%App\Foo%'
                    decorated: '@App\Foo.inner'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    sentence: 'Use Humbug\App\Foo, Humbug\App\Bar; or (Humbug\App\Baz).'
                    service_locator_id: '.service_locator.abc.Humbug\App\Foo'
                    event: 'kernel.controller_arguments.Humbug\App\Attribute\Cache'
                    profiler: 'Humbug\App\Foo->bar'
                    parameter: '%Humbug\App\Foo%'
                    decorated: '@Humbug\App\Foo.inner'
                YAML,
        ];

        yield 'class-like names already prefixed' => [
            <<<'YAML'
                services:
                    Humbug\Acme\Foo: '@Humbug\Acme\Bar'
                    Humbug\Acme\: ~
                    humbug\Acme\Baz: ~
                    HumbugAcme\Qux: ~
                    _PhpScoper6c2b4e4f2ad8\Acme\Quux: ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\Acme\Foo: '@Humbug\Acme\Bar'
                    Humbug\Acme\: ~
                    Humbug\humbug\Acme\Baz: ~
                    Humbug\HumbugAcme\Qux: ~
                    Humbug\_PhpScoper6c2b4e4f2ad8\Acme\Quux: ~
                YAML,
        ];

        yield 'global class-like names' => [
            <<<'YAML'
                services:
                    Foo: '@Bar'
                    \Baz: ~
                    Closure:
                        factory: [Closure, fromCallable]
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Foo: '@Bar'
                    \Baz: ~
                    Closure:
                        factory: [Closure, fromCallable]
                YAML,
        ];

        yield 'internal symbols' => [
            <<<'YAML'
                services:
                    Random\Randomizer: ~
                    random\randomizer: ~
                    Random\UnknownClass: ~
                    Random\:
                        resource: '../src/Random/'
                parameters:
                    internal_function: Dom\import_simplexml
                    internal_constant: !php/const Dom\HTML_NO_DEFAULT_NS
                    internal_class_constant: !php/const Random\IntervalBoundary::ClosedOpen
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Random\Randomizer: ~
                    random\randomizer: ~
                    Humbug\Random\UnknownClass: ~
                    Humbug\Random\:
                        resource: '../src/Random/'
                parameters:
                    internal_function: Dom\import_simplexml
                    internal_constant: !php/const Dom\HTML_NO_DEFAULT_NS
                    internal_class_constant: !php/const Random\IntervalBoundary::ClosedOpen
                YAML,
        ];

        yield 'excluded symbols' => [
            <<<'YAML'
                services:
                    Acme\ExcludedClass: ~
                    acme\excludedclass: ~
                    Acme\ExcludedClass\Child: ~
                    Acme\:
                        resource: '../src/'
                parameters:
                    function: Acme\excluded_function
                    class_constant: !php/const Acme\ExcludedClass::BAR
                    constant: !php/const Acme\EXCLUDED_CONSTANT
                YAML,
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['Acme\ExcludedClass']),
                excludedFunctions: SymbolRegistry::create(['Acme\excluded_function']),
                excludedConstants: SymbolRegistry::createForConstants(['Acme\EXCLUDED_CONSTANT']),
            ),
            <<<'YAML'
                services:
                    Acme\ExcludedClass: ~
                    acme\excludedclass: ~
                    Humbug\Acme\ExcludedClass\Child: ~
                    Humbug\Acme\:
                        resource: '../src/'
                parameters:
                    function: Acme\excluded_function
                    class_constant: !php/const Acme\ExcludedClass::BAR
                    constant: !php/const Acme\EXCLUDED_CONSTANT
                YAML,
        ];

        yield 'excluded namespaces' => [
            <<<'YAML'
                services:
                    Acme\Foo: '@Acme\Bar'
                    Acme\Sub\Foo: ~
                    acme\Baz: ~
                    \Acme\Qux: ~
                    "Acme\\Quux": ~
                    Acme\:
                        resource: '../src/'
                    \Acme\Sub\:
                        resource: '../src/Sub/'
                    AcmeBundle\Foo: ~
                    AcmeBundle\: ~
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            <<<'YAML'
                services:
                    Acme\Foo: '@Acme\Bar'
                    Acme\Sub\Foo: ~
                    acme\Baz: ~
                    \Acme\Qux: ~
                    "Acme\\Quux": ~
                    Acme\:
                        resource: '../src/'
                    \Acme\Sub\:
                        resource: '../src/Sub/'
                    Humbug\AcmeBundle\Foo: ~
                    Humbug\AcmeBundle\: ~
                YAML,
        ];

        yield 'excluded namespace regex' => [
            <<<'YAML'
                services:
                    Acme\Foo: ~
                    Acme\: ~
                    Emca\Foo: ~
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(namespaceRegexes: ['/^Acme$/']),
            ),
            <<<'YAML'
                services:
                    Acme\Foo: ~
                    Acme\: ~
                    Humbug\Emca\Foo: ~
                YAML,
        ];

        yield 'exposed symbols' => [
            <<<'YAML'
                services:
                    Acme\ExposedClass: ~
                    Acme\Exposed\Foo: ~
                    Acme\Exposed\: ~
                parameters:
                    function: Acme\exposed_function
                YAML,
            SymbolsConfiguration::create(
                exposedNamespaces: NamespaceRegistry::create(['Acme\Exposed']),
                exposedClasses: SymbolRegistry::create(['Acme\ExposedClass']),
                exposedFunctions: SymbolRegistry::create(['Acme\exposed_function']),
            ),
            <<<'YAML'
                services:
                    Humbug\Acme\ExposedClass: ~
                    Humbug\Acme\Exposed\Foo: ~
                    Humbug\Acme\Exposed\: ~
                parameters:
                    function: Humbug\Acme\exposed_function
                YAML,
        ];

        yield 'exposed constant' => [
            <<<'YAML'
                parameters:
                    constant: !php/const Acme\EXPOSED_CONSTANT
                YAML,
            SymbolsConfiguration::create(
                exposedConstants: SymbolRegistry::createForConstants(['Acme\EXPOSED_CONSTANT']),
            ),
            <<<'YAML'
                parameters:
                    constant: !php/const Acme\EXPOSED_CONSTANT
                YAML,
        ];

        yield 'flow collections' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments: [{ key: "\x20App\\InFlowMapping" }, "\x20App\\InFlowSequence", [nested, "\x20App\\Nested"], 'App\Bar # App\InQuotes']
                        tags: [{ name: 'app.tag # App\InQuotes', class: "\x20App\\InTag" }]
                    App\Baz: { class: "\x20App\\Qux", 'App\Key # App\InQuotes': ~, "\x20App\\Key": ~ } # App\Comment
                    App\Quux: [] # App\Comment
                    App\Corge: {} # App\Comment
                    App\Grault: ["\x20App\\FirstItem",
                        "\x20App\\ItemOnTheNextLine"]
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments: [{ key: "\x20Humbug\\App\\InFlowMapping" }, "\x20Humbug\\App\\InFlowSequence", [nested, "\x20Humbug\\App\\Nested"], 'Humbug\App\Bar # Humbug\App\InQuotes']
                        tags: [{ name: 'app.tag # Humbug\App\InQuotes', class: "\x20Humbug\\App\\InTag" }]
                    Humbug\App\Baz: { class: "\x20Humbug\\App\\Qux", 'Humbug\App\Key # Humbug\App\InQuotes': ~, "\x20Humbug\\App\\Key": ~ } # App\Comment
                    Humbug\App\Quux: [] # App\Comment
                    Humbug\App\Corge: {} # App\Comment
                    Humbug\App\Grault: ["\x20Humbug\\App\\FirstItem",
                        "\x20Humbug\\App\\ItemOnTheNextLine"]
                YAML,
        ];

        yield 'quoted scalars' => [
            <<<'YAML'
                'App\Key # App\InQuotes': 'It''s App\Foo # App\InQuotes'
                "\x20App\\Key # App\\InQuotes": "Say \"App\\Foo\" # App\\InQuotes" # App\Comment
                "\x20App\\Key": ~
                key:
                    - "\x20App\\Item" # App\Comment
                    - 'App\Item # App\InQuotes'
                    - ? "\x20App\\ComplexKey"
                      : "\x20App\\ComplexValue"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                'Humbug\App\Key # Humbug\App\InQuotes': 'It''s Humbug\App\Foo # Humbug\App\InQuotes'
                "\x20Humbug\\App\\Key # Humbug\\App\\InQuotes": "Say \"Humbug\\App\\Foo\" # Humbug\\App\\InQuotes" # App\Comment
                "\x20Humbug\\App\\Key": ~
                key:
                    - "\x20Humbug\\App\\Item" # App\Comment
                    - 'Humbug\App\Item # Humbug\App\InQuotes'
                    - ? "\x20Humbug\\App\\ComplexKey"
                      : "\x20Humbug\\App\\ComplexValue"
                YAML,
        ];

        yield 'quote and hash inside a plain scalar' => [
            <<<'YAML'
                services:
                    app.foo:
                        arguments:
                            - it's App\Foo
                            - a#b App\Bar
                            - -"\x20App\\Baz"
                            - key:"\x20App\\Qux"
                    App\Quux: ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    app.foo:
                        arguments:
                            - it's Humbug\App\Foo
                            - a#b Humbug\App\Bar
                            - -"\x20App\\Baz"
                            - key:"\x20App\\Qux"
                    Humbug\App\Quux: ~
                YAML,
        ];

        yield 'block scalars' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments:
                            - | # App\Comment
                                App\Literal "\x20App\\NotDoubleQuoted"

                                    App\MoreIndented
                            - >2-
                                 App\Folded
                            - |+
                                App\Kept

                    "\x20App\\AfterTheBlockScalar": ~
                    App\Bar:
                        - '>'
                        - |
                          App\AtTheEndOfTheFile
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments:
                            - | # App\Comment
                                Humbug\App\Literal "\x20App\\NotDoubleQuoted"

                                    Humbug\App\MoreIndented
                            - >2-
                                 Humbug\App\Folded
                            - |+
                                Humbug\App\Kept

                    "\x20Humbug\\App\\AfterTheBlockScalar": ~
                    Humbug\App\Bar:
                        - '>'
                        - |
                          Humbug\App\AtTheEndOfTheFile
                YAML,
        ];

        yield 'unterminated single-quoted scalar' => [
            <<<'YAML'
                services:
                    App\Foo: 'App\Bar # App\InQuotes
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo: 'Humbug\App\Bar # Humbug\App\InQuotes
                YAML,
        ];

        yield 'unterminated double-quoted scalar' => [
            <<<'YAML'
                services:
                    App\Foo: "\x20App\\Bar # App\\InQuotes\
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo: "\x20Humbug\\App\\Bar # Humbug\\App\\InQuotes\
                YAML,
        ];

        yield 'escaped character at the start of a class-like name' => [
            <<<'YAML'
                parameters:
                    hexadecimal: "\x41pp\\Foo"
                    tab: "\tApp\\Bar"
                    escaped_line_break: "App\\Baz\
                      \\Qux"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    hexadecimal: "Humbug\\\x41pp\\Foo"
                    tab: "\tHumbug\\App\\Bar"
                    escaped_line_break: "Humbug\\App\\Baz\
                      \\Qux"
                YAML,
        ];

        yield 'expression with double backslashes outside of its strings' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments: ['@=service("App\\Foo").bar(App\\Baz, "see App\\Qux")']
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments: ['@=service("Humbug\\App\\Foo").bar(App\\Baz, "see Humbug\\App\\Qux")']
                YAML,
        ];

        yield 'empty quoted scalars' => [
            <<<'YAML'
                - '' # App\SingleQuotedComment
                - "" # App\\DoubleQuotedComment
                - 'a''' # App\EscapedQuoteComment
                - "\x20App\\Last" # App\\LastComment
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                - '' # App\SingleQuotedComment
                - "" # App\\DoubleQuotedComment
                - 'a''' # App\EscapedQuoteComment
                - "\x20Humbug\\App\\Last" # App\\LastComment
                YAML,
        ];

        yield 'JSON-like flow mapping' => [
            <<<'YAML'
                services: {"\x20App\\Foo":{"class":"\x20App\\Bar"}}
                "\x20App\\AfterFlow": ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services: {"\x20Humbug\\App\\Foo":{"class":"\x20Humbug\\App\\Bar"}}
                "\x20Humbug\\App\\AfterFlow": ~
                YAML,
        ];

        yield 'indicators inside plain scalars' => [
            <<<'YAML'
                - a:[ "\x20App\\AfterColon" ]
                - [a:"\x20App\\AfterColonInFlow"]
                - a, "\x20App\\AfterComma"
                - a# App\NotAComment
                - a] b} "\x20App\\AfterClosingBracket"
                "\x20App\\AfterClosingBrackets": ~
                - "\x20App\\Hash #": App\AfterHashKey
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                - a:[ "\x20App\\AfterColon" ]
                - [a:"\x20App\\AfterColonInFlow"]
                - a, "\x20App\\AfterComma"
                - a# Humbug\App\NotAComment
                - a] b} "\x20App\\AfterClosingBracket"
                "\x20Humbug\\App\\AfterClosingBrackets": ~
                - "\x20Humbug\\App\\Hash #": Humbug\App\AfterHashKey
                YAML,
        ];

        yield 'end of block scalars' => [
            <<<'YAML'
                top: |
                  App\Literal "\x20App\\NotDoubleQuoted"
                "\x20App\\AfterTheBlockScalar": ~
                list:
                    - |
                      App\Literal "\x20App\\NotDoubleQuoted"
                    - "\x20App\\Sibling"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                top: |
                  Humbug\App\Literal "\x20App\\NotDoubleQuoted"
                "\x20Humbug\\App\\AfterTheBlockScalar": ~
                list:
                    - |
                      Humbug\App\Literal "\x20App\\NotDoubleQuoted"
                    - "\x20Humbug\\App\\Sibling"
                YAML,
        ];

        yield 'block scalars after a less indented block scalar' => [
            <<<'YAML'
                a:
                    b: |
                        App\Literal
                c: |
                    "\x20App\\NotDoubleQuoted" # App\NotAComment
                d: >
                    service("App\\Foo").bar(App\\Baz)
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                a:
                    b: |
                        Humbug\App\Literal
                c: |
                    "\x20App\\NotDoubleQuoted" # Humbug\App\NotAComment
                d: >
                    service("Humbug\\App\\Foo").bar(App\\Baz)
                YAML,
        ];

        yield 'Unicode escape sequences' => [
            <<<'YAML'
                parameters:
                    letter: "éApp\\Foo"
                    long: "\U00000041pp\\Bar"
                    invalid_code_point: "\UFFFFFFFFApp\\Baz"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    letter: "Humbug\\éApp\\Foo"
                    long: "Humbug\\\U00000041pp\\Bar"
                    invalid_code_point: "\UFFFFFFFFHumbug\\App\\Baz"
                YAML,
        ];

        yield 'excluded class with escaped characters' => [
            <<<'YAML'
                parameters:
                    excluded: "\x41pp\\Foo"
                    not_excluded: "\x41pp\\Bar"
                YAML,
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Foo']),
            ),
            <<<'YAML'
                parameters:
                    excluded: "\x41pp\\Foo"
                    not_excluded: "Humbug\\\x41pp\\Bar"
                YAML,
        ];

        yield 'escaped Windows line break in a double-quoted scalar' => [
            "key: \"App\\\\Foo\\\r\n  \\\\Bar\"\r\n",
            SymbolsConfiguration::create(),
            "key: \"Humbug\\\\App\\\\Foo\\\r\n  \\\\Bar\"\r\n",
        ];

        yield 'escaped line break inside a class-like name' => [
            "class: \"App\\\\Fo\\\n  o\"\nwindows_class: \"App\\\\Fo\\\r\n  o\"\r\n",
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['App\Foo']),
            ),
            "class: \"App\\\\Fo\\\n  o\"\nwindows_class: \"App\\\\Fo\\\r\n  o\"\r\n",
        ];

        yield 'line of whitespaces inside a block scalar' => [
            "list:\n    - |\n      App\\Literal\n  \n      \"\\x20App\\\\InTheBlockScalar\"\n",
            SymbolsConfiguration::create(),
            "list:\n    - |\n      Humbug\\App\\Literal\n  \n      \"\\x20App\\\\InTheBlockScalar\"\n",
        ];

        yield 'escaped quote in an expression' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments: ['@=service("App\\Foo").say("it\"s")']
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments: ['@=service("Humbug\\App\\Foo").say("it\"s")']
                YAML,
        ];

        yield 'escaped quotes outside of an expression' => [
            <<<'YAML'
                steps:
                    - run: echo "say \"hello\" to App\Foo"
                payload: '{"msg": "say \"hello\"", "class": "App\\Foo"}'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                steps:
                    - run: echo "say \"hello\" to Humbug\App\Foo"
                payload: '{"msg": "say \"hello\"", "class": "Humbug\\App\\Foo"}'
                YAML,
        ];

        yield 'unknown escape sequence inside an expression string' => [
            <<<'YAML'
                parameters:
                    mixed_escaping: '"App\Foo\\Bar"'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    mixed_escaping: '"App\Foo\\Bar"'
                YAML,
        ];

        yield 'class-like names followed by a type or call syntax' => [
            <<<'YAML'
                parameters:
                    array_type: App\Foo[]
                    intersection_type: App\Foo&App\Bar
                    function_call: App\foo()
                    fragment: App\Foo#method
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    array_type: Humbug\App\Foo[]
                    intersection_type: Humbug\App\Foo&Humbug\App\Bar
                    function_call: Humbug\App\foo()
                    fragment: Humbug\App\Foo#method
                YAML,
        ];

        yield 'paths after a parameter or a drive letter' => [
            <<<'YAML'
                parameters:
                    parameter_path: '%kernel.project_dir%\var\cache'
                    plain_parameter_path: %kernel.project_dir%\src\App
                    forward_slash_drive: 'D:/Program Files/App\Foo'
                    class: App\Foo
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    parameter_path: '%kernel.project_dir%\var\cache'
                    plain_parameter_path: %kernel.project_dir%\src\App
                    forward_slash_drive: 'D:/Program Files/App\Foo'
                    class: Humbug\App\Foo
                YAML,
        ];

        yield 'block scalar of a mapping in a sequence' => [
            <<<'YAML'
                jobs:
                    - run: |
                          echo App\Foo
                      name: "\x20App\\Bar" # App\Comment
                    - name: App\Baz
                      script: >-
                          App\Qux
                      # App\Comment
                      "\x20App\\Key": ~
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                jobs:
                    - run: |
                          echo Humbug\App\Foo
                      name: "\x20Humbug\\App\\Bar" # App\Comment
                    - name: Humbug\App\Baz
                      script: >-
                          Humbug\App\Qux
                      # App\Comment
                      "\x20Humbug\\App\\Key": ~
                YAML,
        ];

        yield 'exposed class and function' => [
            <<<'YAML'
                parameters:
                    class: Acme\ExposedClass
                    function: Acme\exposed_function
                YAML,
            SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Acme\ExposedClass']),
                exposedFunctions: SymbolRegistry::create(['Acme\exposed_function']),
            ),
            <<<'YAML'
                parameters:
                    class: Humbug\Acme\ExposedClass
                    function: Humbug\Acme\exposed_function
                YAML,
        ];

        yield 'expression string before a class-like name' => [
            <<<'YAML'
                parameters:
                    mixed: '"App\\Foo" App\Bar'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    mixed: '"Humbug\\App\\Foo" Humbug\App\Bar'
                YAML,
        ];

        yield 'expression strings in a quoted scalar with the same quotes' => [
            <<<'YAML'
                services:
                    App\Foo:
                        arguments: ['@=service(''App\\Bar'')', "@=service(\"App\\\\Baz\")"]
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                services:
                    Humbug\App\Foo:
                        arguments: ['@=service(''Humbug\\App\\Bar'')', "@=service(\"Humbug\\\\App\\\\Baz\")"]
                YAML,
        ];

        yield 'escape sequences inside an expression string' => [
            <<<'YAML'
                parameters:
                    expression: |
                        service("\"App\\Foo\"") ~ service('\'App\\Bar\'') ~ "\nApp\\Baz" ~ "\tApp\\Qux" ~ "\rApp\\Quux" ~ "\vApp\\Unknown"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    expression: |
                        service("\"Humbug\\App\\Foo\"") ~ service('\'Humbug\\App\\Bar\'') ~ "\nHumbug\\App\\Baz" ~ "\tHumbug\\App\\Qux" ~ "\rHumbug\\App\\Quux" ~ "\vApp\\Unknown"
                YAML,
        ];

        yield 'block scalar indentation' => [
            <<<'YAML'
                indicator: |2
                      "\x20App\\MoreIndentedFirstLine"
                    "\x20App\\LessIndentedLine"
                empty: |
                sibling: "\x20App\\AfterAnEmptyBlockScalar"
                one_space: |
                 "\x20App\\IndentedByOneSpace"
                one_space_indicator: |1
                 "\x20App\\IndentedByOneSpaceWithAnIndicator"
                last: "\x20App\\Last"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                indicator: |2
                      "\x20App\\MoreIndentedFirstLine"
                    "\x20App\\LessIndentedLine"
                empty: |
                sibling: "\x20Humbug\\App\\AfterAnEmptyBlockScalar"
                one_space: |
                 "\x20App\\IndentedByOneSpace"
                one_space_indicator: |1
                 "\x20App\\IndentedByOneSpaceWithAnIndicator"
                last: "\x20Humbug\\App\\Last"
                YAML,
        ];

        yield 'flow indicator and hash inside a plain scalar' => [
            <<<'YAML'
                - a[ "\x20App\\InPlainScalar"
                - b #'App\Comment'
                - c,#(App\InPlainScalar)
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                - a[ "\x20App\\InPlainScalar"
                - b #'App\Comment'
                - c,#(Humbug\App\InPlainScalar)
                YAML,
        ];

        yield 'serialized object after a class-like name' => [
            <<<'YAML'
                App\Key: !php/object O:7:"App\Foo":0:{}
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                Humbug\App\Key: !php/object O:7:"App\Foo":0:{}
                YAML,
        ];

        yield 'escaped multibyte character' => [
            <<<'YAML'
                quoted: "\éApp\\Foo"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                quoted: "\éHumbug\\App\\Foo"
                YAML,
        ];

        yield 'byte order mark' => [
            "\xEF\xBB\xBFApp\\Foo: ~\n",
            SymbolsConfiguration::create(),
            "\xEF\xBB\xBFHumbug\\App\\Foo: ~\n",
        ];

        yield 'byte order mark followed by a comment' => [
            "\xEF\xBB\xBF# App\\Comment\nApp\\Foo: ~\n",
            SymbolsConfiguration::create(),
            "\xEF\xBB\xBF# App\\Comment\nHumbug\\App\\Foo: ~\n",
        ];

        yield 'namespace and class-like name wildcards' => [
            <<<'YAML'
                framework:
                    messenger:
                        routing:
                            'App\Message\*': async
                            App\Message\Foo*: async
                            "App\\Event\\*": async
                            'Acme\Message\*': async
                            Acme\Message\Foo*: async
                            '*': sync
                YAML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme']),
            ),
            <<<'YAML'
                framework:
                    messenger:
                        routing:
                            'Humbug\App\Message\*': async
                            Humbug\App\Message\Foo*: async
                            "Humbug\\App\\Event\\*": async
                            'Acme\Message\*': async
                            Acme\Message\Foo*: async
                            '*': sync
                YAML,
        ];

        yield 'apostrophe before an expression' => [
            <<<'YAML'
                title: User's list
                condition: service('App\\Foo').check(request)
                description: |
                    the user's service('App\\Foo')
                    l’été's service("App\\Foo")
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                title: User's list
                condition: service('Humbug\\App\\Foo').check(request)
                description: |
                    the user's service('Humbug\\App\\Foo')
                    l’été's service("Humbug\\App\\Foo")
                YAML,
        ];

        yield 'block scalars with an indentation indicator in a sequence' => [
            <<<'YAML'
                jobs:
                    - run: |2
                          echo App\Foo
                      "\x20App\\Key": "\n\nHello"
                    -   "\x20App\\Run": >1-
                         # App\Foo
                        name: "\n\nHello"
                    - - run: |
                        name: "\n\nHello"
                    - |2
                      "App\Foo"
                    - "\n\nHello"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                jobs:
                    - run: |2
                          echo Humbug\App\Foo
                      "\x20Humbug\\App\\Key": "\n\nHello"
                    -   "\x20Humbug\\App\\Run": >1-
                         # Humbug\App\Foo
                        name: "\n\nHello"
                    - - run: |
                        name: "\n\nHello"
                    - |2
                      "Humbug\App\Foo"
                    - "\n\nHello"
                YAML,
        ];

        yield 'symfony fixture configuration: config/routes.yaml' => [
            <<<'YAML'
                #index:
                #    path: /
                #    controller: App\Controller\DefaultController::index

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                #index:
                #    path: /
                #    controller: App\Controller\DefaultController::index

                YAML,
        ];

        yield 'application config/services.yaml with a PSR-4 resource, _instanceof and class ids' => [
            <<<'YAML'
                # This file is the entry point to configure your own services.
                parameters:
                    app.greeting: 'Hello'

                services:
                    _defaults:
                        autowire: true
                        autoconfigure: true
                        bind:
                            string $greeting: '%app.greeting%'

                    _instanceof:
                        App\Notifier\NotifierInterface:
                            tags: ['app.notifier']

                    # App\Controller\:
                    #     resource: '../src/Controller/'
                    #     tags: ['controller.service_arguments']

                    App\:
                        resource: '../src/*'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/Entity/'
                            - '../src/Kernel.php'

                    App\Notifier\NotifierChain:
                        arguments: [!tagged_iterator app.notifier]

                    App\Notifier\NotifierInterface: '@App\Notifier\EmailNotifier'

                    App\Command\GreetCommand:
                        arguments:
                            $notifier: '@App\Notifier\NotifierChain'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # This file is the entry point to configure your own services.
                parameters:
                    app.greeting: 'Hello'

                services:
                    _defaults:
                        autowire: true
                        autoconfigure: true
                        bind:
                            string $greeting: '%app.greeting%'

                    _instanceof:
                        Humbug\App\Notifier\NotifierInterface:
                            tags: ['app.notifier']

                    # App\Controller\:
                    #     resource: '../src/Controller/'
                    #     tags: ['controller.service_arguments']

                    Humbug\App\:
                        resource: '../src/*'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/Entity/'
                            - '../src/Kernel.php'

                    Humbug\App\Notifier\NotifierChain:
                        arguments: [!tagged_iterator app.notifier]

                    Humbug\App\Notifier\NotifierInterface: '@Humbug\App\Notifier\EmailNotifier'

                    Humbug\App\Command\GreetCommand:
                        arguments:
                            $notifier: '@Humbug\App\Notifier\NotifierChain'
                YAML,
        ];

        yield 'symfony/framework-bundle 6.4 recipe: config/services.yaml' => [
            <<<'YAML'
                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices.html#use-parameters-for-application-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    App\:
                        resource: '../src/'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/Entity/'
                            - '../src/Kernel.php'

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices.html#use-parameters-for-application-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    Humbug\App\:
                        resource: '../src/'
                        exclude:
                            - '../src/DependencyInjection/'
                            - '../src/Entity/'
                            - '../src/Kernel.php'

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
        ];

        yield 'symfony/framework-bundle 7.4 and 8.2 recipes: config/services.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../vendor/symfony/dependency-injection/Loader/schema/services.schema.json

                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.
                # See also https://symfony.com/doc/current/service_container/import.html

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices.html#use-parameters-for-application-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    App\:
                        resource: '../src/'

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../vendor/symfony/dependency-injection/Loader/schema/services.schema.json

                # This file is the entry point to configure your own services.
                # Files in the packages/ subdirectory configure your dependencies.
                # See also https://symfony.com/doc/current/service_container/import.html

                # Put parameters here that don't need to change on each machine where the app is deployed
                # https://symfony.com/doc/current/best_practices.html#use-parameters-for-application-configuration
                parameters:

                services:
                    # default configuration for services in *this* file
                    _defaults:
                        autowire: true      # Automatically injects dependencies in your services.
                        autoconfigure: true # Automatically registers your services as commands, event subscribers, etc.

                    # makes classes in src/ available to be used as services
                    # this creates a service per class whose id is the fully-qualified class name
                    Humbug\App\:
                        resource: '../src/'

                    # add more service definitions when explicit configuration is needed
                    # please note that last definitions always *replace* previous ones

                YAML,
        ];

        yield 'symfony/framework-bundle 6.4 recipe: config/packages/framework.yaml' => [
            <<<'YAML'
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'
                    annotations: false
                    http_method_override: false
                    handle_all_throwables: true

                    # Enables session support. Note that the session will ONLY be started if you read or write from it.
                    # Remove or comment this section to explicitly disable session support.
                    session:
                        handler_id: null
                        cookie_secure: auto
                        cookie_samesite: lax

                    #esi: true
                    #fragments: true
                    php_errors:
                        log: true

                when@test:
                    framework:
                        test: true
                        session:
                            storage_factory_id: session.storage.factory.mock_file

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'
                    annotations: false
                    http_method_override: false
                    handle_all_throwables: true

                    # Enables session support. Note that the session will ONLY be started if you read or write from it.
                    # Remove or comment this section to explicitly disable session support.
                    session:
                        handler_id: null
                        cookie_secure: auto
                        cookie_samesite: lax

                    #esi: true
                    #fragments: true
                    php_errors:
                        log: true

                when@test:
                    framework:
                        test: true
                        session:
                            storage_factory_id: session.storage.factory.mock_file

                YAML,
        ];

        yield 'symfony/framework-bundle 7.4 recipe: config/packages/framework.yaml' => [
            <<<'YAML'
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'

                    # Note that the session will be started ONLY if you read or write from it.
                    session: true

                    #esi: true
                    #fragments: true

                when@test:
                    framework:
                        test: true
                        session:
                            storage_factory_id: session.storage.factory.mock_file

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'

                    # Note that the session will be started ONLY if you read or write from it.
                    session: true

                    #esi: true
                    #fragments: true

                when@test:
                    framework:
                        test: true
                        session:
                            storage_factory_id: session.storage.factory.mock_file

                YAML,
        ];

        yield 'symfony/framework-bundle 8.2 recipe: config/packages/framework.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'

                    # Note that the session will be started ONLY if you read or write from it.
                    session:
                        isolate_attributes: true

                    #esi: true
                    #fragments: true

                when@test:
                    framework:
                        test: true

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                # see https://symfony.com/doc/current/reference/configuration/framework.html
                framework:
                    secret: '%env(APP_SECRET)%'

                    # Note that the session will be started ONLY if you read or write from it.
                    session:
                        isolate_attributes: true

                    #esi: true
                    #fragments: true

                when@test:
                    framework:
                        test: true

                YAML,
        ];

        yield 'symfony/framework-bundle 8.2 recipe: config/packages/cache.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                #cache:
                    # Unique name of your app: used to compute stable namespaces for cache keys.
                    #prefix_seed: your_vendor_name/app_name

                    # The "app" cache stores to the filesystem by default.
                    # The data in this cache should persist between deploys.
                    # Other options include:

                    # Redis
                    #app: cache.adapter.redis
                    #default_redis_provider: redis://localhost

                    # APCu (not recommended with heavy random-write workloads as memory fragmentation can cause perf issues)
                    #app: cache.adapter.apcu

                    # Namespaced pools use the above "app" backend by default
                    #pools:
                        #my.dedicated.cache: null

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                #cache:
                    # Unique name of your app: used to compute stable namespaces for cache keys.
                    #prefix_seed: your_vendor_name/app_name

                    # The "app" cache stores to the filesystem by default.
                    # The data in this cache should persist between deploys.
                    # Other options include:

                    # Redis
                    #app: cache.adapter.redis
                    #default_redis_provider: redis://localhost

                    # APCu (not recommended with heavy random-write workloads as memory fragmentation can cause perf issues)
                    #app: cache.adapter.apcu

                    # Namespaced pools use the above "app" backend by default
                    #pools:
                        #my.dedicated.cache: null

                YAML,
        ];

        yield 'symfony/framework-bundle 6.4 recipe: config/routes/framework.yaml' => [
            <<<'YAML'
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.xml'
                        prefix: /_error

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.xml'
                        prefix: /_error

                YAML,
        ];

        yield 'symfony/framework-bundle 8.2 recipe: config/routes/framework.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../../vendor/symfony/routing/Loader/schema/routing.schema.json
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.php'
                        prefix: /_error

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../../vendor/symfony/routing/Loader/schema/routing.schema.json
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.php'
                        prefix: /_error

                YAML,
        ];

        yield 'symfony/routing 6.2 recipe: config/routes.yaml' => [
            <<<'YAML'
                controllers:
                    resource:
                        path: ../src/Controller/
                        namespace: App\Controller
                    type: attribute

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                controllers:
                    resource:
                        path: ../src/Controller/
                        namespace: Humbug\App\Controller
                    type: attribute

                YAML,
        ];

        yield 'symfony/routing 7.4 recipe: config/routes.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../vendor/symfony/routing/Loader/schema/routing.schema.json

                # This file is the entry point to configure the routes of your app.
                # Methods with the #[Route] attribute are automatically imported.
                # See also https://symfony.com/doc/current/routing.html

                # To list all registered routes, run the following command:
                #   bin/console debug:router

                controllers:
                    resource: routing.controllers

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../vendor/symfony/routing/Loader/schema/routing.schema.json

                # This file is the entry point to configure the routes of your app.
                # Methods with the #[Route] attribute are automatically imported.
                # See also https://symfony.com/doc/current/routing.html

                # To list all registered routes, run the following command:
                #   bin/console debug:router

                controllers:
                    resource: routing.controllers

                YAML,
        ];

        yield 'symfony/routing 6.2 recipe: config/packages/routing.yaml' => [
            <<<'YAML'
                framework:
                    router:
                        utf8: true

                        # Configure how to generate URLs in non-HTTP contexts, such as CLI commands.
                        # See https://symfony.com/doc/current/routing.html#generating-urls-in-commands
                        #default_uri: http://localhost

                when@prod:
                    framework:
                        router:
                            strict_requirements: null

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                framework:
                    router:
                        utf8: true

                        # Configure how to generate URLs in non-HTTP contexts, such as CLI commands.
                        # See https://symfony.com/doc/current/routing.html#generating-urls-in-commands
                        #default_uri: http://localhost

                when@prod:
                    framework:
                        router:
                            strict_requirements: null

                YAML,
        ];

        yield 'symfony/routing 7.4 recipe: config/packages/routing.yaml' => [
            <<<'YAML'
                framework:
                    router:
                        # Configure how to generate URLs in non-HTTP contexts, such as CLI commands.
                        # See https://symfony.com/doc/current/routing.html#generating-urls-in-commands
                        default_uri: '%env(DEFAULT_URI)%'

                when@prod:
                    framework:
                        router:
                            strict_requirements: null

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                framework:
                    router:
                        # Configure how to generate URLs in non-HTTP contexts, such as CLI commands.
                        # See https://symfony.com/doc/current/routing.html#generating-urls-in-commands
                        default_uri: '%env(DEFAULT_URI)%'

                when@prod:
                    framework:
                        router:
                            strict_requirements: null

                YAML,
        ];

        yield 'symfony/security-bundle 6.4 recipe: config/packages/security.yaml' => [
            <<<'YAML'
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }
                    firewalls:
                        dev:
                            pattern: ^/(_profiler(/|$)|(_wdt|css|images|js)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory

                            # activate different ways to authenticate
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Easy way to control access for large sections of your site
                    # Note: Only the *first* access control that matches will be used
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                when@test:
                    security:
                        password_hashers:
                            # By default, password hashers are resource intensive and take time. This is
                            # important to generate secure password hashes. In tests however, secure hashes
                            # are not important, waste resources and increase test times. The following
                            # reduces the work factor to the lowest possible values.
                            Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface:
                                algorithm: auto
                                cost: 4 # Lowest possible value for bcrypt
                                time_cost: 3 # Lowest possible value for argon
                                memory_cost: 10 # Lowest possible value for argon

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Humbug\Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }
                    firewalls:
                        dev:
                            pattern: ^/(_profiler(/|$)|(_wdt|css|images|js)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory

                            # activate different ways to authenticate
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Easy way to control access for large sections of your site
                    # Note: Only the *first* access control that matches will be used
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                when@test:
                    security:
                        password_hashers:
                            # By default, password hashers are resource intensive and take time. This is
                            # important to generate secure password hashes. In tests however, secure hashes
                            # are not important, waste resources and increase test times. The following
                            # reduces the work factor to the lowest possible values.
                            Humbug\Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface:
                                algorithm: auto
                                cost: 4 # Lowest possible value for bcrypt
                                time_cost: 3 # Lowest possible value for argon
                                memory_cost: 10 # Lowest possible value for argon

                YAML,
        ];

        yield 'symfony/security-bundle 8.2 recipe: config/packages/security.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'

                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }

                    firewalls:
                        dev:
                            # Ensure dev tools and static assets are always allowed
                            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory
                            user_checker_on_refresh: true

                            # Activate different ways to authenticate:
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Note: Only the *first* matching rule is applied
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Humbug\Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'

                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }

                    firewalls:
                        dev:
                            # Ensure dev tools and static assets are always allowed
                            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory
                            user_checker_on_refresh: true

                            # Activate different ways to authenticate:
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Note: Only the *first* matching rule is applied
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                YAML,
        ];

        yield 'doctrine/doctrine-bundle 2.13 recipe: config/packages/doctrine.yaml' => [
            <<<'YAML'
                doctrine:
                    dbal:
                        url: '%env(resolve:DATABASE_URL)%'

                        # IMPORTANT: You MUST configure your server version,
                        # either here or in the DATABASE_URL env var (see .env file)
                        #server_version: '16'

                        profiling_collect_backtrace: '%kernel.debug%'
                        use_savepoints: true
                    orm:
                        auto_generate_proxy_classes: true
                        enable_lazy_ghost_objects: true
                        report_fields_where_declared: true
                        validate_xml_mapping: true
                        naming_strategy: doctrine.orm.naming_strategy.underscore_number_aware
                        identity_generation_preferences:
                            Doctrine\DBAL\Platforms\PostgreSQLPlatform: identity
                        auto_mapping: true
                        mappings:
                            App:
                                type: attribute
                                is_bundle: false
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'App\Entity'
                                alias: App
                        controller_resolver:
                            auto_mapping: false

                when@test:
                    doctrine:
                        dbal:
                            # "TEST_TOKEN" is typically set by ParaTest
                            dbname_suffix: '_test%env(default::TEST_TOKEN)%'

                when@prod:
                    doctrine:
                        orm:
                            auto_generate_proxy_classes: false
                            proxy_dir: '%kernel.build_dir%/doctrine/orm/Proxies'
                            query_cache_driver:
                                type: pool
                                pool: doctrine.system_cache_pool
                            result_cache_driver:
                                type: pool
                                pool: doctrine.result_cache_pool

                    framework:
                        cache:
                            pools:
                                doctrine.result_cache_pool:
                                    adapter: cache.app
                                doctrine.system_cache_pool:
                                    adapter: cache.system

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                doctrine:
                    dbal:
                        url: '%env(resolve:DATABASE_URL)%'

                        # IMPORTANT: You MUST configure your server version,
                        # either here or in the DATABASE_URL env var (see .env file)
                        #server_version: '16'

                        profiling_collect_backtrace: '%kernel.debug%'
                        use_savepoints: true
                    orm:
                        auto_generate_proxy_classes: true
                        enable_lazy_ghost_objects: true
                        report_fields_where_declared: true
                        validate_xml_mapping: true
                        naming_strategy: doctrine.orm.naming_strategy.underscore_number_aware
                        identity_generation_preferences:
                            Humbug\Doctrine\DBAL\Platforms\PostgreSQLPlatform: identity
                        auto_mapping: true
                        mappings:
                            App:
                                type: attribute
                                is_bundle: false
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'Humbug\App\Entity'
                                alias: App
                        controller_resolver:
                            auto_mapping: false

                when@test:
                    doctrine:
                        dbal:
                            # "TEST_TOKEN" is typically set by ParaTest
                            dbname_suffix: '_test%env(default::TEST_TOKEN)%'

                when@prod:
                    doctrine:
                        orm:
                            auto_generate_proxy_classes: false
                            proxy_dir: '%kernel.build_dir%/doctrine/orm/Proxies'
                            query_cache_driver:
                                type: pool
                                pool: doctrine.system_cache_pool
                            result_cache_driver:
                                type: pool
                                pool: doctrine.result_cache_pool

                    framework:
                        cache:
                            pools:
                                doctrine.result_cache_pool:
                                    adapter: cache.app
                                doctrine.system_cache_pool:
                                    adapter: cache.system

                YAML,
        ];

        yield 'doctrine/doctrine-bundle 3.1 recipe: config/packages/doctrine.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                doctrine:
                    dbal:
                        url: '%env(resolve:DATABASE_URL)%'

                        # IMPORTANT: You MUST configure your server version,
                        # either here or in the DATABASE_URL env var (see .env file)
                        #server_version: '16'

                        profiling_collect_backtrace: '%kernel.debug%'
                    orm:
                        validate_xml_mapping: true
                        naming_strategy: doctrine.orm.naming_strategy.underscore
                        identity_generation_preferences:
                            Doctrine\DBAL\Platforms\PostgreSQLPlatform: identity
                        auto_mapping: true
                        mappings:
                            App:
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'App\Entity'

                when@test:
                    doctrine:
                        dbal:
                            # "TEST_TOKEN" is typically set by ParaTest
                            dbname_suffix: '_test%env(default::TEST_TOKEN)%'

                when@prod:
                    doctrine:
                        orm:
                            query_cache_driver:
                                pool: doctrine.system_cache_pool
                            result_cache_driver:
                                pool: doctrine.result_cache_pool

                    cache:
                        pools:
                            doctrine.result_cache_pool: null
                            doctrine.system_cache_pool:
                                adapter: cache.system

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                doctrine:
                    dbal:
                        url: '%env(resolve:DATABASE_URL)%'

                        # IMPORTANT: You MUST configure your server version,
                        # either here or in the DATABASE_URL env var (see .env file)
                        #server_version: '16'

                        profiling_collect_backtrace: '%kernel.debug%'
                    orm:
                        validate_xml_mapping: true
                        naming_strategy: doctrine.orm.naming_strategy.underscore
                        identity_generation_preferences:
                            Humbug\Doctrine\DBAL\Platforms\PostgreSQLPlatform: identity
                        auto_mapping: true
                        mappings:
                            App:
                                dir: '%kernel.project_dir%/src/Entity'
                                prefix: 'Humbug\App\Entity'

                when@test:
                    doctrine:
                        dbal:
                            # "TEST_TOKEN" is typically set by ParaTest
                            dbname_suffix: '_test%env(default::TEST_TOKEN)%'

                when@prod:
                    doctrine:
                        orm:
                            query_cache_driver:
                                pool: doctrine.system_cache_pool
                            result_cache_driver:
                                pool: doctrine.result_cache_pool

                    cache:
                        pools:
                            doctrine.result_cache_pool: null
                            doctrine.system_cache_pool:
                                adapter: cache.system

                YAML,
        ];

        yield 'symfony/messenger 6.0 recipe: config/packages/messenger.yaml' => [
            <<<'YAML'
                framework:
                    messenger:
                        # Uncomment this (and the failed transport below) to send failed messages to this transport for later handling.
                        # failure_transport: failed

                        transports:
                            # https://symfony.com/doc/current/messenger.html#transport-configuration
                            # async: '%env(MESSENGER_TRANSPORT_DSN)%'
                            # failed: 'doctrine://default?queue_name=failed'
                            sync: 'sync://'

                        routing:
                            # Route your messages to the transports
                            # 'App\Message\YourMessage': async

                # when@test:
                #    framework:
                #        messenger:
                #            transports:
                #                # replace with your transport name here (e.g., my_transport: 'in-memory://')
                #                # For more Messenger testing tools, see https://github.com/zenstruck/messenger-test
                #                async: 'in-memory://'

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                framework:
                    messenger:
                        # Uncomment this (and the failed transport below) to send failed messages to this transport for later handling.
                        # failure_transport: failed

                        transports:
                            # https://symfony.com/doc/current/messenger.html#transport-configuration
                            # async: '%env(MESSENGER_TRANSPORT_DSN)%'
                            # failed: 'doctrine://default?queue_name=failed'
                            sync: 'sync://'

                        routing:
                            # Route your messages to the transports
                            # 'App\Message\YourMessage': async

                # when@test:
                #    framework:
                #        messenger:
                #            transports:
                #                # replace with your transport name here (e.g., my_transport: 'in-memory://')
                #                # For more Messenger testing tools, see https://github.com/zenstruck/messenger-test
                #                async: 'in-memory://'

                YAML,
        ];

        yield 'symfony/messenger 8.2 recipe: config/packages/messenger.yaml' => [
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                messenger:
                    # Uncomment this (and the failed transport below) to send failed messages to this transport for later handling.
                    # failure_transport: failed

                    transports:
                        # https://symfony.com/doc/current/messenger.html#transport-configuration
                        # async: '%env(MESSENGER_TRANSPORT_DSN)%'
                        # failed:
                        #     dsn: 'doctrine://default?queue_name=failed'
                        #     sign: true
                        sync: 'sync://'

                    routing:
                        # Route your messages to the transports
                        # 'App\Message\YourMessage': async

                # when@test:
                #    messenger:
                #        transports:
                #            # replace with your transport name here (e.g., my_transport: 'in-memory://')
                #            # For more Messenger testing tools, see https://github.com/zenstruck/messenger-test
                #            async: 'in-memory://'

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                # yaml-language-server: $schema=../schema.json
                messenger:
                    # Uncomment this (and the failed transport below) to send failed messages to this transport for later handling.
                    # failure_transport: failed

                    transports:
                        # https://symfony.com/doc/current/messenger.html#transport-configuration
                        # async: '%env(MESSENGER_TRANSPORT_DSN)%'
                        # failed:
                        #     dsn: 'doctrine://default?queue_name=failed'
                        #     sign: true
                        sync: 'sync://'

                    routing:
                        # Route your messages to the transports
                        # 'App\Message\YourMessage': async

                # when@test:
                #    messenger:
                #        transports:
                #            # replace with your transport name here (e.g., my_transport: 'in-memory://')
                #            # For more Messenger testing tools, see https://github.com/zenstruck/messenger-test
                #            async: 'in-memory://'

                YAML,
        ];

        yield 'symfony/framework-bundle 6.4 and 7.4 recipes: config/packages/cache.yaml' => [
            <<<'YAML'
                framework:
                    cache:
                        # Unique name of your app: used to compute stable namespaces for cache keys.
                        #prefix_seed: your_vendor_name/app_name

                        # The "app" cache stores to the filesystem by default.
                        # The data in this cache should persist between deploys.
                        # Other options include:

                        # Redis
                        #app: cache.adapter.redis
                        #default_redis_provider: redis://localhost

                        # APCu (not recommended with heavy random-write workloads as memory fragmentation can cause perf issues)
                        #app: cache.adapter.apcu

                        # Namespaced pools use the above "app" backend by default
                        #pools:
                            #my.dedicated.cache: null

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                framework:
                    cache:
                        # Unique name of your app: used to compute stable namespaces for cache keys.
                        #prefix_seed: your_vendor_name/app_name

                        # The "app" cache stores to the filesystem by default.
                        # The data in this cache should persist between deploys.
                        # Other options include:

                        # Redis
                        #app: cache.adapter.redis
                        #default_redis_provider: redis://localhost

                        # APCu (not recommended with heavy random-write workloads as memory fragmentation can cause perf issues)
                        #app: cache.adapter.apcu

                        # Namespaced pools use the above "app" backend by default
                        #pools:
                            #my.dedicated.cache: null

                YAML,
        ];

        yield 'symfony/framework-bundle 7.4 recipe: config/routes/framework.yaml' => [
            <<<'YAML'
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.php'
                        prefix: /_error

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                when@dev:
                    _errors:
                        resource: '@FrameworkBundle/Resources/config/routing/errors.php'
                        prefix: /_error

                YAML,
        ];

        yield 'symfony/security-bundle 7.4 recipe: config/packages/security.yaml' => [
            <<<'YAML'
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'

                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }

                    firewalls:
                        dev:
                            # Ensure dev tools and static assets are always allowed
                            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory

                            # Activate different ways to authenticate:
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Note: Only the *first* matching rule is applied
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                when@test:
                    security:
                        password_hashers:
                            # Password hashers are resource-intensive by design to ensure security.
                            # In tests, it's safe to reduce their cost to improve performance.
                            Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface:
                                algorithm: auto
                                cost: 4 # Lowest possible value for bcrypt
                                time_cost: 3 # Lowest possible value for argon
                                memory_cost: 10 # Lowest possible value for argon

                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                security:
                    # https://symfony.com/doc/current/security.html#registering-the-user-hashing-passwords
                    password_hashers:
                        Humbug\Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'

                    # https://symfony.com/doc/current/security.html#loading-the-user-the-user-provider
                    providers:
                        users_in_memory: { memory: null }

                    firewalls:
                        dev:
                            # Ensure dev tools and static assets are always allowed
                            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
                            security: false
                        main:
                            lazy: true
                            provider: users_in_memory

                            # Activate different ways to authenticate:
                            # https://symfony.com/doc/current/security.html#the-firewall

                            # https://symfony.com/doc/current/security/impersonating_user.html
                            # switch_user: true

                    # Note: Only the *first* matching rule is applied
                    access_control:
                        # - { path: ^/admin, roles: ROLE_ADMIN }
                        # - { path: ^/profile, roles: ROLE_USER }

                when@test:
                    security:
                        password_hashers:
                            # Password hashers are resource-intensive by design to ensure security.
                            # In tests, it's safe to reduce their cost to improve performance.
                            Humbug\Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface:
                                algorithm: auto
                                cost: 4 # Lowest possible value for bcrypt
                                time_cost: 3 # Lowest possible value for argon
                                memory_cost: 10 # Lowest possible value for argon

                YAML,
        ];
    }

    public static function provideKnownLimitations(): iterable
    {
        // TODO: leave a date format as is
        yield 'date format which reads like a class-like name' => [
            <<<'YAML'
                parameters:
                    date_format: 'H\h i\m'
                    http_date_format: 'D, d M Y H:i:s \G\M\T'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    date_format: 'Humbug\H\h Humbug\i\m'
                    http_date_format: 'D, d M Y H:i:s \Humbug\G\M\T'
                YAML,
        ];

        // TODO: prefix the class-like names of a regex
        yield 'regex matching class-like names' => [
            <<<'YAML'
                parameters:
                    regex: '#^App\\(?:Controller\\|Command\\)#'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    regex: '#^App\\(?:Controller\\|Command\\)#'
                YAML,
        ];

        // TODO: leave a relative path without a file extension as is
        yield 'relative path without a file extension' => [
            <<<'YAML'
                parameters:
                    binary: vendor\bin\phpunit
                    directory: 'src\Foo'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    binary: Humbug\vendor\bin\phpunit
                    directory: 'Humbug\src\Foo'
                YAML,
        ];

        // TODO: leave a relative path with a file extension as is
        yield 'relative path with a file extension' => [
            <<<'YAML'
                parameters:
                    php_file: src\App\Foo.php
                    yaml_file: config\App\services.yaml
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    php_file: Humbug\src\App\Foo.php
                    yaml_file: Humbug\config\App\services.yaml
                YAML,
        ];

        // TODO: leave a Windows path with a space as is
        yield 'Windows path with a space' => [
            <<<'YAML'
                script: |
                    cd C:\Program Files\App
                    php App\Foo
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                script: |
                    cd C:\Program Humbug\Files\App
                    php Humbug\App\Foo
                YAML,
        ];

        // TODO: prefix the class of a serialized object
        yield 'serialized object' => [
            <<<'YAML'
                parameters:
                    single_quoted: !php/object 'O:7:"App\Foo":0:{}'
                    double_quoted: !php/object "O:7:\"App\\Foo\":0:{}"
                    plain: !php/object O:7:"App\Foo":0:{}
                    block: !php/object |
                        O:7:"App\Foo":0:{}
                    next: App\Foo
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    single_quoted: !php/object 'O:7:"App\Foo":0:{}'
                    double_quoted: !php/object "O:7:\"App\\Foo\":0:{}"
                    plain: !php/object O:7:"App\Foo":0:{}
                    block: !php/object |
                        O:7:"App\Foo":0:{}
                    next: Humbug\App\Foo
                YAML,
        ];

        // TODO: leave a constant exposed by a regex as is
        yield 'constant exposed by a regex' => [
            <<<'YAML'
                parameters:
                    constant: !php/const Acme\EXPOSED_CONSTANT
                YAML,
            SymbolsConfiguration::create(
                exposedConstants: SymbolRegistry::createForConstants(regexes: ['/^Acme\\\EXPOSED_/']),
            ),
            <<<'YAML'
                parameters:
                    constant: !php/const Humbug\Acme\EXPOSED_CONSTANT
                YAML,
        ];

        // TODO: prefix a name with a combining character
        yield 'class-like names with combining characters' => [
            "decomposed_namespace: Cafe\u{301}\\Foo\ndecomposed_class: App\\Cafe\u{301}\n",
            SymbolsConfiguration::create(),
            "decomposed_namespace: Cafe\u{301}\\Foo\ndecomposed_class: App\\Cafe\u{301}\n",
        ];

        // TODO: prefix the names of a file that is not valid UTF-8
        yield 'text that is not valid UTF-8' => [
            "plain: \xE9 App\\Foo\nquoted: '\xE9 App\\Bar'\ndouble_quoted: \"\xE9 App\\\\Baz\"\nlatin1_name: caf\xE9\\Foo\n",
            SymbolsConfiguration::create(),
            "plain: \xE9 App\\Foo\nquoted: '\xE9 App\\Bar'\ndouble_quoted: \"\xE9 App\\\\Baz\"\nlatin1_name: caf\xE9\\Foo\n",
        ];

        // TODO: prefix a fully-qualified name after a colon
        yield 'fully-qualified enum name in an environment variable processor' => [
            <<<'YAML'
                parameters:
                    enum: '%env(enum:App\Suit:X)%'
                    fully_qualified_enum: '%env(enum:\App\Suit:X)%'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                parameters:
                    enum: '%env(enum:Humbug\App\Suit:X)%'
                    fully_qualified_enum: '%env(enum:\App\Suit:X)%'
                YAML,
        ];

        // TODO: leave a regex which reads like a class-like name as is
        yield 'regex which reads like a class-like name' => [
            <<<'YAML'
                requirements:
                    year: '\d\d\d\d'
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                requirements:
                    year: '\Humbug\d\d\d\d'
                YAML,
        ];

        // TODO: decode a double-quoted scalar on the line of a document marker
        yield 'double-quoted scalar on the line of a document marker' => [
            <<<'YAML'
                --- "\x20App\\Foo"
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                --- "\x20App\\Foo"
                YAML,
        ];

        // TODO: prefix a quoted part on the continuation line of a plain scalar
        yield 'quoted part on the continuation line of a plain scalar' => [
            <<<'YAML'
                text: foo
                    "App\Foo" bar
                YAML,
            SymbolsConfiguration::create(),
            <<<'YAML'
                text: foo
                    "App\Foo" bar
                YAML,
        ];

        // TODO: prefix the names after a comment in a file with CR-only line endings
        yield 'CR-only line endings' => [
            "class: App\\Foo\r# comment\rother_class: App\\Bar\r",
            SymbolsConfiguration::create(),
            "class: Humbug\\App\\Foo\r# comment\rother_class: App\\Bar\r",
        ];
    }

    public function test_it_scopes_yaml_files_with_a_namespaced_prefix(): void
    {
        $scoper = new YamlScoper(
            $this->decoratedScoper,
            'Humbug\Scoped',
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
        );

        $contents = <<<'YAML'
            services:
                App\Plain: '@App\SingleQuoted'
                "App\\DoubleQuoted":
                    factory: '@=service("App\\Expression").create()'
                    arguments: ["@=service('App\\\\ExpressionInDoubleQuotes')"]
                Humbug\Scoped\App\Prefixed: ~
                Humbug\App\PartlyPrefixed: ~
            YAML;

        $expected = <<<'YAML'
            services:
                Humbug\Scoped\App\Plain: '@Humbug\Scoped\App\SingleQuoted'
                "Humbug\\Scoped\\App\\DoubleQuoted":
                    factory: '@=service("Humbug\\Scoped\\App\\Expression").create()'
                    arguments: ["@=service('Humbug\\\\Scoped\\\\App\\\\ExpressionInDoubleQuotes')"]
                Humbug\Scoped\App\Prefixed: ~
                Humbug\Scoped\Humbug\App\PartlyPrefixed: ~
            YAML;

        $actual = $scoper->scope('file.yaml', $contents);

        self::assertSame($expected, $actual);
    }

    #[DataProvider('provideLargeYamlPieces')]
    public function test_it_scopes_a_name_after_a_large_piece_of_yaml(string $piece): void
    {
        $scoper = new YamlScoper(
            $this->decoratedScoper,
            'Humbug',
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
        );

        $actual = $scoper->scope('file.yaml', $piece."\n\"\\x20App\\\\Foo\": '@=service(\"App\\\\Foo\")'\n");

        self::assertSame("\n\"\\x20Humbug\\\\App\\\\Foo\": '@=service(\"Humbug\\\\App\\\\Foo\")'\n", substr($actual, strlen($piece)));
    }

    public static function provideLargeYamlPieces(): iterable
    {
        $text = str_repeat('some text ', 200_000);

        yield 'comment' => ['# '.$text];
        yield 'plain scalar' => ['key: '.$text];
        yield 'single-quoted scalar' => ["key: '".$text."'"];
        yield 'double-quoted scalar' => ['key: "'.$text.'"'];
        yield 'expression string' => ['key: \'"'.$text.'\\\"\''];
        yield 'block scalar' => ["key: |\n  ".$text];
        yield 'blank lines' => ["key: |\n".str_repeat("  \n", 400_000).'  text'];
    }
}
