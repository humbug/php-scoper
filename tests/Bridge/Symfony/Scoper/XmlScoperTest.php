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
#[CoversClass(XmlScoper::class)]
#[CoversClass(XmlLexer::class)]
#[CoversClass(ClassNamePrefixer::class)]
#[CoversClass(TextView::class)]
class XmlScoperTest extends TestCase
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

    #[DataProvider('provideXmlFilesExtensions')]
    public function test_it_can_scope_xml_files(string $file, bool $scoped): void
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

        $scoper = new XmlScoper(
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

    public static function provideXmlFilesExtensions(): iterable
    {
        yield ['file.xml', true];
        yield ['file.XML', true];
        yield ['file.xm', false];
        yield ['file.ml', false];
        yield ['file', false];
    }

    #[DataProvider('provideXmlFiles')]
    #[DataProvider('provideKnownLimitations')]
    public function test_it_scopes__xm_l_files(
        string $contents,
        SymbolsConfiguration $symbolsConfiguration,
        string $expected,
    ): void {
        $scoper = new XmlScoper(
            $this->decoratedScoper,
            'Humbug',
            (new ConfigurationSymbolReflectorFactory(InternalSymbolReflector::createWithPhpStormStubs()))
                ->create($symbolsConfiguration),
        );

        $actual = $scoper->scope('file.xml', $contents);

        self::assertSame($expected, $actual);

        $this->decoratedScoperProphecy
            ->scope(Argument::cetera())
            ->shouldHaveBeenCalledTimes(0);
    }

    public static function provideXmlFiles(): iterable
    {
        yield 'empty' => [
            '',
            SymbolsConfiguration::create(),
            '',
        ];

        yield 'PSR-4 service locator' => [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <!-- Default configuration for services in *this* file -->
                        <defaults autowire="true" autoconfigure="true" public="false" />

                        <prototype namespace="App\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                        <prototype namespace="Acme\App\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <!-- Default configuration for services in *this* file -->
                        <defaults autowire="true" autoconfigure="true" public="false" />

                        <prototype namespace="Humbug\App\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                        <prototype namespace="Humbug\Acme\App\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                    </services>
                </container>
                XML,
        ];

        yield 'PSR-4 service locator with excluded namespace' => [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <!-- Default configuration for services in *this* file -->
                        <defaults autowire="true" autoconfigure="true" public="false" />

                        <prototype namespace="Acme\Foo\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                        <prototype namespace="Acme\Bar\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme\Foo'],
                ),
            ),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <!-- Default configuration for services in *this* file -->
                        <defaults autowire="true" autoconfigure="true" public="false" />

                        <prototype namespace="Acme\Foo\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                        <prototype namespace="Humbug\Acme\Bar\" resource="../src/*" exclude="../src/{Entity,Migrations,Tests}" />
                    </services>
                </container>
                XML,
        ];

        yield 'service with alias' => [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="App\Mail\PhpMailer" public="false" />

                        <service id="app.mailer" alias="App\Mail\PhpMailer" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Humbug\App\Mail\PhpMailer" public="false" />

                        <service id="app.mailer" alias="Humbug\App\Mail\PhpMailer" />
                    </services>
                </container>
                XML,
        ];

        yield 'class-like pattern' => [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="App\Mail\PhpMailer" />
                        <service id="1\2" />

                        <service id="s1" class="App\Mail\PhpMailer" alias="App\Mail\PhpMailer" />
                        <service id="s2" class="1\2" alias="1\2" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Humbug\App\Mail\PhpMailer" />
                        <service id="1\2" />

                        <service id="s1" class="Humbug\App\Mail\PhpMailer" alias="Humbug\App\Mail\PhpMailer" />
                        <service id="s2" class="1\2" alias="1\2" />
                    </services>
                </container>
                XML,
        ];

        yield 'service with argument' => [
            <<<'XML'
                <!-- app/config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="foo" class="App\Foo">
                            <argument type="service">
                                <service class="App\AnonymousBar" />
                            </argument>
                        </service>
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- app/config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="foo" class="Humbug\App\Foo">
                            <argument type="service">
                                <service class="Humbug\App\AnonymousBar" />
                            </argument>
                        </service>
                    </services>
                </container>
                XML,
        ];

        yield 'service with tag' => [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="App\Twig\AppExtension" public="false">
                            <tag name="twig.extension" property="App\Twig\AppExtension" />
                        </service>
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Humbug\App\Twig\AppExtension" public="false">
                            <tag name="twig.extension" property="Humbug\App\Twig\AppExtension" />
                        </service>
                    </services>
                </container>
                XML,
        ];

        yield [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Acme\Foo" />
                        <service class="Acme\Bar" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(
                exposedClasses: SymbolRegistry::create(['Acme\Foo']),
            ),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Humbug\Acme\Foo" />
                        <service class="Humbug\Acme\Bar" />
                    </services>
                </container>
                XML,
        ];

        yield [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Foo">
                            <argument id="Acme\Baz" />
                        </service>
                        <service class="Closure" />
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Foo">
                            <argument id="Humbug\Acme\Baz" />
                        </service>
                        <service class="Closure" />
                    </services>
                </container>
                XML,
        ];

        yield [
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Acme\Foo">
                            <argument id="Acme\Bar" />
                        </service>
                        <service id="Emca\Foo">
                            <argument id="Emca\Bar" />
                        </service>
                    </services>
                </container>
                XML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(
                    ['Acme'],
                ),
            ),
            <<<'XML'
                <!-- config/services.xml -->
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services
                        http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <service id="Acme\Foo">
                            <argument id="Acme\Bar" />
                        </service>
                        <service id="Humbug\Emca\Foo">
                            <argument id="Humbug\Emca\Bar" />
                        </service>
                    </services>
                </container>
                XML,
        ];

        yield 'class-like name already prefixed with a service locator of the same namespace' => [
            <<<'XML'
                <services>
                    <service id="a" class="Acme\Foo" />
                    <service id="b">
                        <argument>Acme\:bar</argument>
                    </service>
                    <prototype namespace="Acme\" resource="../src/*" />
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id="a" class="Humbug\Acme\Foo" />
                    <service id="b">
                        <argument>Humbug\Acme\:bar</argument>
                    </service>
                    <prototype namespace="Humbug\Acme\" resource="../src/*" />
                </services>
                XML,
        ];

        yield 'PSR-4 service locator with a leading backslash and excluded namespace' => [
            <<<'XML'
                <services>
                    <prototype namespace="\Acme\Foo\" resource="../src/Foo/*" />
                    <prototype namespace="\Acme\Bar\" resource="../src/Bar/*" />
                </services>
                XML,
            SymbolsConfiguration::create(
                excludedNamespaces: NamespaceRegistry::create(['Acme\Foo']),
            ),
            <<<'XML'
                <services>
                    <prototype namespace="\Acme\Foo\" resource="../src/Foo/*" />
                    <prototype namespace="\Humbug\Acme\Bar\" resource="../src/Bar/*" />
                </services>
                XML,
        ];

        yield 'service definition attributes and elements' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services https://symfony.com/schema/dic/services/services-1.0.xsd">

                    <parameters>
                        <parameter key="app.handler_class">App\Handler</parameter>
                        <parameter key="app.handler_name" type="constant">App\Handler::NAME</parameter>
                    </parameters>

                    <services>
                        <defaults autowire="true" autoconfigure="true">
                            <bind key="App\LoggerInterface $auditLogger" type="service" id="App\AuditLogger" />
                            <bind key="$handlers" type="tagged_iterator" tag="app.handler" />
                        </defaults>

                        <instanceof id="App\HandlerInterface">
                            <tag name="app.handler" />
                        </instanceof>

                        <prototype namespace="App\" resource="../src/">
                            <exclude>../src/{Entity,Kernel.php}</exclude>
                        </prototype>

                        <service id="app.foo" class="App\Foo" parent="App\AbstractFoo" decorates="App\DecoratedFoo" decoration-inner-name="App\Foo.inner">
                            <argument type="service" id="App\Bar" on-invalid="null" />
                            <argument type="service" id="App\Foo.inner" />
                            <argument type="constant">App\Foo::BAR</argument>
                            <argument key-type="constant" key="App\Foo::BAZ">baz</argument>
                            <argument type="expression">service('App\\Mailer').getMailerMethod()</argument>
                            <argument type="tagged_iterator" tag="app.handler" exclude="App\Handler\Excluded" />
                            <argument type="service_closure" id="App\Bar" />
                            <argument type="collection">
                                <argument key="App\Bar" type="service" id="App\Bar" />
                            </argument>
                            <argument type="service">
                                <service class="App\Anonymous" />
                            </argument>
                            <property name="logger" type="service" id="App\Logger" />
                            <call method="setLogger">
                                <argument type="service" id="App\Logger" />
                            </call>
                            <tag name="messenger.message_handler" handles="App\Message\Foo" />
                            <tag name="kernel.event_listener">
                                <attribute name="event">App\Event\FooEvent</attribute>
                            </tag>
                            <configurator service="App\FooConfigurator" method="configure" />
                        </service>

                        <service id="app.class_factory" class="App\Foo">
                            <factory class="App\FooFactory" method="create" />
                            <configurator class="App\FooConfigurator" method="configure" />
                        </service>
                        <service id="app.service_factory" class="App\Foo">
                            <factory service="App\FooFactory" method="create" />
                        </service>
                        <service id="app.function_factory" class="App\Foo">
                            <factory function="App\create_foo" />
                        </service>
                        <service id="app.expression_factory" class="App\Foo">
                            <factory expression="service('App\\FooFactory').create()" />
                        </service>
                        <service id="app.from_callable" class="App\FooInterface">
                            <from-callable method="bar">
                                <service class="App\Foo" />
                            </from-callable>
                        </service>

                        <service id="App\LoggerInterface $auditLogger" alias="App\AuditLogger" />

                        <stack id="app.stack">
                            <service class="App\Middleware" />
                        </stack>
                    </services>

                    <when env="test">
                        <services>
                            <service id="App\Clock" alias="App\FrozenClock" />
                        </services>
                    </when>
                </container>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>
                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services https://symfony.com/schema/dic/services/services-1.0.xsd">

                    <parameters>
                        <parameter key="app.handler_class">Humbug\App\Handler</parameter>
                        <parameter key="app.handler_name" type="constant">Humbug\App\Handler::NAME</parameter>
                    </parameters>

                    <services>
                        <defaults autowire="true" autoconfigure="true">
                            <bind key="Humbug\App\LoggerInterface $auditLogger" type="service" id="Humbug\App\AuditLogger" />
                            <bind key="$handlers" type="tagged_iterator" tag="app.handler" />
                        </defaults>

                        <instanceof id="Humbug\App\HandlerInterface">
                            <tag name="app.handler" />
                        </instanceof>

                        <prototype namespace="Humbug\App\" resource="../src/">
                            <exclude>../src/{Entity,Kernel.php}</exclude>
                        </prototype>

                        <service id="app.foo" class="Humbug\App\Foo" parent="Humbug\App\AbstractFoo" decorates="Humbug\App\DecoratedFoo" decoration-inner-name="Humbug\App\Foo.inner">
                            <argument type="service" id="Humbug\App\Bar" on-invalid="null" />
                            <argument type="service" id="Humbug\App\Foo.inner" />
                            <argument type="constant">Humbug\App\Foo::BAR</argument>
                            <argument key-type="constant" key="Humbug\App\Foo::BAZ">baz</argument>
                            <argument type="expression">service('Humbug\\App\\Mailer').getMailerMethod()</argument>
                            <argument type="tagged_iterator" tag="app.handler" exclude="Humbug\App\Handler\Excluded" />
                            <argument type="service_closure" id="Humbug\App\Bar" />
                            <argument type="collection">
                                <argument key="Humbug\App\Bar" type="service" id="Humbug\App\Bar" />
                            </argument>
                            <argument type="service">
                                <service class="Humbug\App\Anonymous" />
                            </argument>
                            <property name="logger" type="service" id="Humbug\App\Logger" />
                            <call method="setLogger">
                                <argument type="service" id="Humbug\App\Logger" />
                            </call>
                            <tag name="messenger.message_handler" handles="Humbug\App\Message\Foo" />
                            <tag name="kernel.event_listener">
                                <attribute name="event">Humbug\App\Event\FooEvent</attribute>
                            </tag>
                            <configurator service="Humbug\App\FooConfigurator" method="configure" />
                        </service>

                        <service id="app.class_factory" class="Humbug\App\Foo">
                            <factory class="Humbug\App\FooFactory" method="create" />
                            <configurator class="Humbug\App\FooConfigurator" method="configure" />
                        </service>
                        <service id="app.service_factory" class="Humbug\App\Foo">
                            <factory service="Humbug\App\FooFactory" method="create" />
                        </service>
                        <service id="app.function_factory" class="Humbug\App\Foo">
                            <factory function="Humbug\App\create_foo" />
                        </service>
                        <service id="app.expression_factory" class="Humbug\App\Foo">
                            <factory expression="service('Humbug\\App\\FooFactory').create()" />
                        </service>
                        <service id="app.from_callable" class="Humbug\App\FooInterface">
                            <from-callable method="bar">
                                <service class="Humbug\App\Foo" />
                            </from-callable>
                        </service>

                        <service id="Humbug\App\LoggerInterface $auditLogger" alias="Humbug\App\AuditLogger" />

                        <stack id="app.stack">
                            <service class="Humbug\App\Middleware" />
                        </stack>
                    </services>

                    <when env="test">
                        <services>
                            <service id="Humbug\App\Clock" alias="Humbug\App\FrozenClock" />
                        </services>
                    </when>
                </container>
                XML,
        ];

        yield 'routes' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>
                <routes xmlns="http://symfony.com/schema/routing"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/routing https://symfony.com/schema/routing/routing-1.0.xsd">

                    <route id="index" path="/" controller="App\Controller\DefaultController::index">
                        <condition>service('App\\Routing\\Checker').check(request)</condition>
                    </route>

                    <route id="legacy" path="/legacy">
                        <default key="_controller">App\Controller\LegacyController::index</default>
                        <requirement key="page">\d+</requirement>
                    </route>

                    <import type="attribute">
                        <resource path="../src/Controller/" namespace="App\Controller" />
                    </import>
                </routes>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>
                <routes xmlns="http://symfony.com/schema/routing"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/routing https://symfony.com/schema/routing/routing-1.0.xsd">

                    <route id="index" path="/" controller="Humbug\App\Controller\DefaultController::index">
                        <condition>service('Humbug\\App\\Routing\\Checker').check(request)</condition>
                    </route>

                    <route id="legacy" path="/legacy">
                        <default key="_controller">Humbug\App\Controller\LegacyController::index</default>
                        <requirement key="page">\d+</requirement>
                    </route>

                    <import type="attribute">
                        <resource path="../src/Controller/" namespace="Humbug\App\Controller" />
                    </import>
                </routes>
                XML,
        ];

        yield 'symfony/framework-bundle 6.4 and 7.4 routing/errors.xml' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>

                <routes xmlns="http://symfony.com/schema/routing"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/routing https://symfony.com/schema/routing/routing-1.0.xsd">

                    <route id="_preview_error" path="/{code}.{_format}">
                        <default key="_controller">error_controller::preview</default>
                        <default key="_format">html</default>
                        <requirement key="code">\d+</requirement>
                    </route>
                </routes>

                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8" ?>

                <routes xmlns="http://symfony.com/schema/routing"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/routing https://symfony.com/schema/routing/routing-1.0.xsd">

                    <route id="_preview_error" path="/{code}.{_format}">
                        <default key="_controller">error_controller::preview</default>
                        <default key="_format">html</default>
                        <requirement key="code">\d+</requirement>
                    </route>
                </routes>

                XML,
        ];

        yield 'Doctrine ORM mapping' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <doctrine-mapping xmlns="http://doctrine-project.org/schemas/orm/doctrine-mapping"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://doctrine-project.org/schemas/orm/doctrine-mapping https://www.doctrine-project.org/schemas/orm/doctrine-mapping.xsd">

                    <entity name="App\Entity\User" repository-class="App\Repository\UserRepository">
                        <id name="id" type="integer"><generator strategy="AUTO" /></id>
                        <many-to-one field="team" target-entity="App\Entity\Team" inversed-by="users" />
                    </entity>
                </doctrine-mapping>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <doctrine-mapping xmlns="http://doctrine-project.org/schemas/orm/doctrine-mapping"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://doctrine-project.org/schemas/orm/doctrine-mapping https://www.doctrine-project.org/schemas/orm/doctrine-mapping.xsd">

                    <entity name="Humbug\App\Entity\User" repository-class="Humbug\App\Repository\UserRepository">
                        <id name="id" type="integer"><generator strategy="AUTO" /></id>
                        <many-to-one field="team" target-entity="Humbug\App\Entity\Team" inversed-by="users" />
                    </entity>
                </doctrine-mapping>
                XML,
        ];

        yield 'PHPUnit configuration' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <phpunit bootstrap="vendor/autoload.php">
                    <extensions>
                        <bootstrap class="App\Tests\Extension" />
                    </extensions>
                    <coverage>
                        <report>
                            <clover outputFile="C:\Temp\clover.xml" />
                        </report>
                    </coverage>
                </phpunit>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <phpunit bootstrap="vendor/autoload.php">
                    <extensions>
                        <bootstrap class="Humbug\App\Tests\Extension" />
                    </extensions>
                    <coverage>
                        <report>
                            <clover outputFile="C:\Temp\clover.xml" />
                        </report>
                    </coverage>
                </phpunit>
                XML,
        ];

        yield 'comments, CDATA sections, processing instructions and doctype' => [
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <!DOCTYPE services [
                    <!ENTITY app "App\Foo">
                ]>
                <!-- App\Commented -->
                <services>
                    <!--
                        <service id="App\CommentedService" />
                    -->
                    <service id="App\Foo"><!-- App\Commented --></service>
                    <argument><![CDATA[App\InCdata & <App\Bar>]]></argument>
                    <?php App\InProcessingInstruction ?>
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <!DOCTYPE services [
                    <!ENTITY app "App\Foo">
                ]>
                <!-- App\Commented -->
                <services>
                    <!--
                        <service id="App\CommentedService" />
                    -->
                    <service id="Humbug\App\Foo"><!-- App\Commented --></service>
                    <argument><![CDATA[Humbug\App\InCdata & <Humbug\App\Bar>]]></argument>
                    <?php App\InProcessingInstruction ?>
                </services>
                XML,
        ];

        yield 'class-like name at the end of a comment' => [
            '<!--A\B--><service id="App\Foo"/>',
            SymbolsConfiguration::create(),
            '<!--A\B--><service id="Humbug\App\Foo"/>',
        ];

        yield 'entities' => [
            <<<'XML'
                <services>
                    <service id="App&#92;Foo" class="App&#x5C;Bar" />
                    <service id="app.expression">
                        <factory expression="service(&quot;App\\FooFactory&quot;).create()" />
                        <argument type="expression">service(&apos;App\\Mailer&apos;)</argument>
                        <argument>&lt;App\Baz&gt;</argument>
                    </service>
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id="Humbug\App&#92;Foo" class="Humbug\App&#x5C;Bar" />
                    <service id="app.expression">
                        <factory expression="service(&quot;Humbug\\App\\FooFactory&quot;).create()" />
                        <argument type="expression">service(&apos;Humbug\\App\\Mailer&apos;)</argument>
                        <argument>&lt;Humbug\App\Baz&gt;</argument>
                    </service>
                </services>
                XML,
        ];

        yield 'single-quoted attributes' => [
            <<<'XML'
                <services>
                    <service id='App\Foo' class='App\Bar' />
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id='Humbug\App\Foo' class='Humbug\App\Bar' />
                </services>
                XML,
        ];

        yield 'text that is not a class-like name' => [
            <<<'XML'
                <parameters>
                    <parameter key="windows_path">C:\Users\App\Foo</parameter>
                    <parameter key="regex">#^App\\(?:Controller\\|Command\\)#</parameter>
                    <parameter key="date_format">Y-m-d\TH:i:sP</parameter>
                    <parameter key="url">https://example.com/App\Foo</parameter>
                    <parameter key="numbered">1\2</parameter>
                </parameters>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <parameters>
                    <parameter key="windows_path">C:\Users\App\Foo</parameter>
                    <parameter key="regex">#^App\\(?:Controller\\|Command\\)#</parameter>
                    <parameter key="date_format">Y-m-d\TH:i:sP</parameter>
                    <parameter key="url">https://example.com/App\Foo</parameter>
                    <parameter key="numbered">1\2</parameter>
                </parameters>
                XML,
        ];

        yield 'class-like names already prefixed' => [
            <<<'XML'
                <services>
                    <service id="Humbug\Acme\Foo" class="humbug\Acme\Bar" />
                    <prototype namespace="Humbug\Acme\" resource="../src/" />
                    <service id="_PhpScoper6c2b4e4f2ad8\Acme\Baz" />
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id="Humbug\Acme\Foo" class="Humbug\humbug\Acme\Bar" />
                    <prototype namespace="Humbug\Acme\" resource="../src/" />
                    <service id="Humbug\_PhpScoper6c2b4e4f2ad8\Acme\Baz" />
                </services>
                XML,
        ];

        yield 'internal and excluded symbols' => [
            <<<'XML'
                <services>
                    <service id="Random\Randomizer" />
                    <service id="Random\UnknownClass" />
                    <prototype namespace="Random\" resource="../src/Random/" />
                    <service id="Acme\ExcludedClass" />
                    <service id="Acme\ExcludedClass\Child" />
                    <service id="app.foo">
                        <factory function="Acme\excluded_function" />
                        <argument type="constant">Acme\EXCLUDED_CONSTANT</argument>
                        <argument type="constant">Acme\ExcludedClass::BAR</argument>
                    </service>
                </services>
                XML,
            SymbolsConfiguration::create(
                excludedClasses: SymbolRegistry::create(['Acme\ExcludedClass']),
                excludedFunctions: SymbolRegistry::create(['Acme\excluded_function']),
                excludedConstants: SymbolRegistry::createForConstants(['Acme\EXCLUDED_CONSTANT']),
            ),
            <<<'XML'
                <services>
                    <service id="Random\Randomizer" />
                    <service id="Humbug\Random\UnknownClass" />
                    <prototype namespace="Humbug\Random\" resource="../src/Random/" />
                    <service id="Acme\ExcludedClass" />
                    <service id="Humbug\Acme\ExcludedClass\Child" />
                    <service id="app.foo">
                        <factory function="Acme\excluded_function" />
                        <argument type="constant">Acme\EXCLUDED_CONSTANT</argument>
                        <argument type="constant">Acme\ExcludedClass::BAR</argument>
                    </service>
                </services>
                XML,
        ];

        yield 'escaped quotes' => [
            <<<'XML'
                <trans-unit id="save">
                    <source>Click on \"Save\"</source>
                    <target>Cliquez sur \"Enregistrer\" App\Foo</target>
                    <note text="say \"hello\"" />
                </trans-unit>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <trans-unit id="save">
                    <source>Click on \"Save\"</source>
                    <target>Cliquez sur \"Enregistrer\" Humbug\App\Foo</target>
                    <note text="say \"hello\"" />
                </trans-unit>
                XML,
        ];

        yield 'class-like names next to an ampersand' => [
            <<<'XML'
                <services>
                    <service id="app.foo" class="App\Foo">
                        <argument>App\Foo&amp;App\Bar</argument>
                        <argument key="type" value="&amp;App\Baz" />
                    </service>
                </services>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id="app.foo" class="Humbug\App\Foo">
                        <argument>Humbug\App\Foo&amp;Humbug\App\Bar</argument>
                        <argument key="type" value="&amp;Humbug\App\Baz" />
                    </service>
                </services>
                XML,
        ];

        yield 'path after a parameter' => [
            <<<'XML'
                <phpunit>
                    <testsuites>
                        <testsuite name="unit">
                            <directory>%kernel.project_dir%\tests\App</directory>
                        </testsuite>
                    </testsuites>
                    <php>
                        <server name="KERNEL_CLASS" value="App\Kernel" />
                    </php>
                </phpunit>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <phpunit>
                    <testsuites>
                        <testsuite name="unit">
                            <directory>%kernel.project_dir%\tests\App</directory>
                        </testsuite>
                    </testsuites>
                    <php>
                        <server name="KERNEL_CLASS" value="Humbug\App\Kernel" />
                    </php>
                </phpunit>
                XML,
        ];

        yield 'byte order mark' => [
            "\xEF\xBB\xBF<?xml version=\"1.0\"?>\n<a class=\"App\\Foo\">App\\Bar</a>\n",
            SymbolsConfiguration::create(),
            "\xEF\xBB\xBF<?xml version=\"1.0\"?>\n<a class=\"Humbug\\App\\Foo\">Humbug\\App\\Bar</a>\n",
        ];

        yield 'malformed XML' => [
            <<<'XML'
                <services>
                    <service id="App\Foo" class="App\Bar
                    < App\Baz
                    <!-- App\Unterminated
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <services>
                    <service id="Humbug\App\Foo" class="Humbug\App\Bar
                    < Humbug\App\Baz
                    <!-- App\Unterminated
                XML,
        ];
    }

    public static function provideKnownLimitations(): iterable
    {
        // TODO: prefix the class-like names of a regex
        yield 'regex matching class-like names' => [
            <<<'XML'
                <?xml version="1.0" ?>

                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <defaults public="false" />

                        <service id="annotations.reader" class="Doctrine\Common\Annotations\AnnotationReader">
                            <call method="addGlobalIgnoredName">
                                <argument>required</argument>
                                <!-- dummy arg to register class_exists as annotation loader only when required -->
                                <argument type="service" id="annotations.dummy_registry" />
                            </call>
                        </service>

                        <service id="annotations.dummy_registry" class="Doctrine\Common\Annotations\AnnotationRegistry">
                            <call method="registerUniqueLoader">
                                <argument>class_exists</argument>
                            </call>
                        </service>

                        <service id="annotations.cached_reader" class="Doctrine\Common\Annotations\CachedReader">
                            <argument type="service" id="annotations.reader" />
                            <argument type="service">
                                <service class="Doctrine\Common\Cache\ArrayCache" />
                            </argument>
                            <argument /><!-- Debug-Flag -->
                        </service>

                        <service id="annotations.filesystem_cache" class="Doctrine\Common\Cache\FilesystemCache">
                            <argument /><!-- Cache-Directory -->
                        </service>

                        <service id="annotations.cache_warmer" class="Symfony\Bundle\FrameworkBundle\CacheWarmer\AnnotationsCacheWarmer">
                            <argument type="service" id="annotations.reader" />
                            <argument>%kernel.cache_dir%/annotations.php</argument>
                            <argument type="service" id="cache.annotations" />
                            <argument>#^Symfony\\(?:Component\\HttpKernel\\|Bundle\\FrameworkBundle\\Controller\\(?!AbstractController$|Controller$))#</argument>
                            <argument>%kernel.debug%</argument>
                        </service>

                        <service id="annotations.cache" class="Symfony\Component\Cache\DoctrineProvider">
                            <argument type="service">
                                <service class="Symfony\Component\Cache\Adapter\PhpArrayAdapter">
                                    <factory class="Symfony\Component\Cache\Adapter\PhpArrayAdapter" method="create" />
                                    <argument>%kernel.cache_dir%/annotations.php</argument>
                                    <argument type="service" id="cache.annotations" />
                                </service>
                            </argument>
                        </service>

                        <service id="annotation_reader" alias="annotations.reader" />
                        <service id="Doctrine\Common\Annotations\Reader" alias="annotation_reader" />
                    </services>
                </container>

                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <?xml version="1.0" ?>

                <container xmlns="http://symfony.com/schema/dic/services"
                    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                    xsi:schemaLocation="http://symfony.com/schema/dic/services http://symfony.com/schema/dic/services/services-1.0.xsd">

                    <services>
                        <defaults public="false" />

                        <service id="annotations.reader" class="Humbug\Doctrine\Common\Annotations\AnnotationReader">
                            <call method="addGlobalIgnoredName">
                                <argument>required</argument>
                                <!-- dummy arg to register class_exists as annotation loader only when required -->
                                <argument type="service" id="annotations.dummy_registry" />
                            </call>
                        </service>

                        <service id="annotations.dummy_registry" class="Humbug\Doctrine\Common\Annotations\AnnotationRegistry">
                            <call method="registerUniqueLoader">
                                <argument>class_exists</argument>
                            </call>
                        </service>

                        <service id="annotations.cached_reader" class="Humbug\Doctrine\Common\Annotations\CachedReader">
                            <argument type="service" id="annotations.reader" />
                            <argument type="service">
                                <service class="Humbug\Doctrine\Common\Cache\ArrayCache" />
                            </argument>
                            <argument /><!-- Debug-Flag -->
                        </service>

                        <service id="annotations.filesystem_cache" class="Humbug\Doctrine\Common\Cache\FilesystemCache">
                            <argument /><!-- Cache-Directory -->
                        </service>

                        <service id="annotations.cache_warmer" class="Humbug\Symfony\Bundle\FrameworkBundle\CacheWarmer\AnnotationsCacheWarmer">
                            <argument type="service" id="annotations.reader" />
                            <argument>%kernel.cache_dir%/annotations.php</argument>
                            <argument type="service" id="cache.annotations" />
                            <argument>#^Symfony\\(?:Component\\HttpKernel\\|Bundle\\FrameworkBundle\\Controller\\(?!AbstractController$|Controller$))#</argument>
                            <argument>%kernel.debug%</argument>
                        </service>

                        <service id="annotations.cache" class="Humbug\Symfony\Component\Cache\DoctrineProvider">
                            <argument type="service">
                                <service class="Humbug\Symfony\Component\Cache\Adapter\PhpArrayAdapter">
                                    <factory class="Humbug\Symfony\Component\Cache\Adapter\PhpArrayAdapter" method="create" />
                                    <argument>%kernel.cache_dir%/annotations.php</argument>
                                    <argument type="service" id="cache.annotations" />
                                </service>
                            </argument>
                        </service>

                        <service id="annotation_reader" alias="annotations.reader" />
                        <service id="Humbug\Doctrine\Common\Annotations\Reader" alias="annotation_reader" />
                    </services>
                </container>

                XML,
        ];

        // TODO: leave a path with a file extension or a space as is
        yield 'paths that read like a namespaced name' => [
            <<<'XML'
                <testsuite name="unit">
                    <file>tests\Foo\BarTest.php</file>
                    <directory>C:\Program Files\App</directory>
                </testsuite>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <testsuite name="unit">
                    <file>Humbug\tests\Foo\BarTest.php</file>
                    <directory>C:\Program Humbug\Files\App</directory>
                </testsuite>
                XML,
        ];

        // TODO: leave a relative path without a file extension as is
        yield 'relative path without a file extension' => [
            <<<'XML'
                <phpunit>
                    <source>
                        <include>
                            <directory>src\Foo</directory>
                        </include>
                    </source>
                </phpunit>
                XML,
            SymbolsConfiguration::create(),
            <<<'XML'
                <phpunit>
                    <source>
                        <include>
                            <directory>Humbug\src\Foo</directory>
                        </include>
                    </source>
                </phpunit>
                XML,
        ];

        // TODO: prefix the names of a file that is not valid UTF-8
        yield 'text that is not valid UTF-8' => [
            "<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?>\n<a class=\"\xE9 App\\Foo\">\xE9 App\\Bar caf\xE9\\Baz</a>\n",
            SymbolsConfiguration::create(),
            "<?xml version=\"1.0\" encoding=\"ISO-8859-1\"?>\n<a class=\"\xE9 App\\Foo\">\xE9 App\\Bar caf\xE9\\Baz</a>\n",
        ];
    }

    #[DataProvider('provideLargeXmlPieces')]
    public function test_it_scopes_a_name_after_a_large_piece_of_xml(string $piece): void
    {
        $scoper = new XmlScoper(
            $this->decoratedScoper,
            'Humbug',
            new ConfigurationSymbolReflector(
                InternalSymbolReflector::createEmpty(),
                SymbolsConfiguration::create(),
            ),
        );

        $actual = $scoper->scope('file.xml', $piece.'<service id="App\Foo"/>');

        self::assertSame('<service id="Humbug\App\Foo"/>', substr($actual, strlen($piece)));
    }

    public static function provideLargeXmlPieces(): iterable
    {
        $text = str_repeat('some text ', 200_000);

        yield 'comment' => ['<!-- '.$text.'-->'];
        yield 'CDATA section' => ['<![CDATA['.$text.']]>'];
        yield 'processing instruction' => ['<?pi '.$text.'?>'];
        yield 'doctype' => ['<!DOCTYPE container ['.$text.']>'];
        yield 'text' => [$text];
        yield 'attribute' => ['<service id="'.$text.'"/>'];
        yield 'tag' => ['<service '.$text.'/>'];
    }
}
