<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\PhpDumper;
use Symfony\Component\DependencyInjection\Reference;

require file_exists(__DIR__.'/vendor/scoper-autoload.php')
    ? __DIR__.'/vendor/scoper-autoload.php'
    : __DIR__.'/vendor/autoload.php';

interface Salute
{
    public function salute(): string;
}

class Foo implements Salute
{
    private $bar;

    public function __construct(Bar $bar)
    {
        $this->bar = $bar;
    }

    public function salute(): string
    {
        return $this->bar->salute();
    }
}

class Bar implements Salute
{
    public function salute(): string
    {
        return "Hello world!";
    }
}

class LazyBar extends Bar
{
    public static bool $constructed = false;

    private string $greeting;

    public function __construct()
    {
        self::$constructed = true;
        $this->greeting = 'Hello lazy world!';
    }

    public function salute(): string
    {
        return $this->greeting;
    }
}

$container = new ContainerBuilder();

$container->register(Foo::class, Foo::class)->addArgument(new Reference(Bar::class))->setPublic(true);
$container->register(Bar::class, Bar::class);

$container->compile();

echo $container->get(Foo::class)->salute().PHP_EOL;

$container = new ContainerBuilder();

$container->registerForAutoconfiguration(Salute::class)->addTag('salute');
$container->register(Bar::class, Bar::class)->setAutoconfigured(true)->setPublic(true);
$container->register(LazyBar::class, LazyBar::class)->setLazy(true)->setPublic(true);

$container->compile();

echo 'Autoconfigured tags: '.implode(', ', array_map(
    static fn (string $id): string => substr((string) strrchr('\\'.$id, '\\'), 1),
    array_keys($container->findTaggedServiceIds('salute')),
)).PHP_EOL;

$dumpedContainerClass = 'Set017DumpedContainer';
$dumpedContainerFile = sys_get_temp_dir().'/set017-'.bin2hex(random_bytes(8)).'.php';
file_put_contents($dumpedContainerFile, (new PhpDumper($container))->dump(['class' => $dumpedContainerClass]));
require $dumpedContainerFile;
unlink($dumpedContainerFile);

$dumpedContainer = new $dumpedContainerClass();

echo $dumpedContainer->get(Bar::class)->salute().PHP_EOL;
$lazyBar = $dumpedContainer->get(LazyBar::class);
echo 'Lazy service constructed before use: '.(LazyBar::$constructed ? 'yes' : 'no').PHP_EOL;
echo $lazyBar->salute().PHP_EOL;
echo 'Lazy service constructed after use: '.(LazyBar::$constructed ? 'yes' : 'no').PHP_EOL;
