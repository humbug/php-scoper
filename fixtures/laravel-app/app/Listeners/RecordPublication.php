<?php

namespace App\Listeners;

use App\Events\PostPublished;
use App\Services\Journal;

class RecordPublication
{
    public function __construct(private Journal $journal)
    {
    }

    public function handle(PostPublished $event): void
    {
        $this->journal->record('listener for the post '.$event->post->id);
    }
}
