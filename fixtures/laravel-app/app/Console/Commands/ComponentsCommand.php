<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ComponentsCommand extends Command
{
    protected $signature = 'app:components {name}';

    public function handle(): int
    {
        $this->components->info('Hello '.$this->argument('name'));
        $this->components->twoColumnDetail('Left', 'Right');
        $this->components->bulletList(['First', 'Second']);
        $this->components->warn('Warning');
        $this->components->error('Error');
        $this->components->alert('Alert');

        return self::SUCCESS;
    }
}
