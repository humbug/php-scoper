<?php

namespace App\Command;

use App\Cache\CachedGreeting;
use App\Formatter\FormatterInterface;
use App\Greeter\GreeterRegistry;
use App\Notifier\NotifierLocator;
use App\Service\ClockInterface;
use App\Service\FrozenClock;
use App\Service\HeavyService;
use App\Validation\AttributeMappedGreeting;
use App\Validation\YamlMappedGreeting;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCommand(name: 'app:greet', description: 'Greets someone with every configured greeter.')]
final class GreetCommand extends Command
{
    public function __construct(
        private readonly GreeterRegistry $greeterRegistry,
        private readonly NotifierLocator $notifierLocator,
        private readonly HeavyService $heavyService,
        #[Autowire(service: 'app.lazy_clock')]
        private readonly ClockInterface $clock,
        #[Autowire('%app.greeting%')]
        private readonly string $greeting,
        /** @var iterable<FormatterInterface> */
        #[AutowireIterator('app.formatter')]
        private readonly iterable $formatters,
        #[Autowire(service: 'app.php_files_cache')]
        private readonly CacheInterface $cache,
        private readonly ContainerBagInterface $parameters,
        private readonly TranslatorInterface $translator,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::OPTIONAL, 'Who to greet.', 'World');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $name = $input->getArgument('name');

        foreach ($this->greeterRegistry->greetAll($name) as $greeting) {
            $output->writeln($greeting);
        }

        $output->writeln($this->notifierLocator->notify('email', 'Hi '.$name));
        $output->writeln($this->notifierLocator->notify('sms', 'Hi '.$name));

        $output->writeln(sprintf('Env greeting: %s', $this->greeting));

        $output->writeln(sprintf('Heavy service constructed before use: %s', HeavyService::$constructed ? 'yes' : 'no'));
        $output->writeln($this->heavyService->compute());
        $output->writeln(sprintf('Heavy service constructed after use: %s', HeavyService::$constructed ? 'yes' : 'no'));

        $output->writeln(sprintf('Clock constructed before use: %s', FrozenClock::$constructed ? 'yes' : 'no'));
        $output->writeln($this->clock->now());
        $output->writeln(sprintf('Clock constructed after use: %s', FrozenClock::$constructed ? 'yes' : 'no'));

        foreach ($this->formatters as $formatter) {
            $output->writeln($formatter->format('Formatted '.$name));
        }

        $computed = false;
        $cachedGreeting = $this->cache->get(
            'greeting',
            static function () use (&$computed): CachedGreeting {
                $computed = true;

                return new CachedGreeting('Hello from the cache');
            },
        );
        $output->writeln(sprintf('%s (computed: %s)', $cachedGreeting->getGreeting(), $computed ? 'yes' : 'no'));

        $output->writeln(sprintf(
            'Config format: %s',
            $this->parameters->has('app.config_format') ? $this->parameters->get('app.config_format') : 'none',
        ));

        $output->writeln($this->translator->trans('greeting', ['%name%' => $name], 'messages', 'fr'));

        $output->writeln(sprintf('Attribute constraint violations: %d', \count($this->validator->validate(new AttributeMappedGreeting('')))));
        $output->writeln(sprintf('YAML constraint violations: %d', \count($this->validator->validate(new YamlMappedGreeting('ab')))));

        return Command::SUCCESS;
    }
}
