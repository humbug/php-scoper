<?php

namespace Acme\Hello\Console;

use Acme\Hello\Hello;
use Illuminate\Console\Command;

class HelloCommand extends Command
{
    protected $signature = 'hello:greet';

    public function handle(Hello $hello): int
    {
        $this->components->info($hello->greet());

        return self::SUCCESS;
    }
}
