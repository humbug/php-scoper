<?php

namespace App\Jobs;

use App\Journal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $label)
    {
    }

    public function handle(): void
    {
        Journal::record('job '.$this->label);
    }
}
