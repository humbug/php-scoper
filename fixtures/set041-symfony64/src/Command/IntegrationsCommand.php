<?php

namespace App\Command;

use App\Messenger\Greeting;
use App\Messenger\LegacySerializableGreeting;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;

#[AsCommand(name: 'app:integrations', description: 'Uses the Symfony components that inspect their own class names.')]
final class IntegrationsCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln((string) (new ExpressionLanguage())->parse('1 + 2', [])->getNodes());

        $serializer = new PhpSerializer();
        $decoded = $serializer->decode($serializer->encode(new Envelope(new Greeting('World'))));
        $output->writeln(sprintf('Decoded message: %s', $decoded->getMessage()->name));

        if (method_exists($serializer, 'getMessageType')) {
            @class_exists(LegacySerializableGreeting::class);

            $encoded = $serializer->encode(new Envelope(new LegacySerializableGreeting('World')));
            $output->writeln(sprintf(
                'Message type of a Serializable message found: %s',
                LegacySerializableGreeting::class === $serializer->getMessageType($encoded) ? 'yes' : 'no',
            ));
        }

        return Command::SUCCESS;
    }
}
