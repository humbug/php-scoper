<?php

namespace App\Listeners;

use App\Events\PostPublished;
use App\Services\Journal;
use Illuminate\Contracts\Queue\ShouldQueue;

class RecordPublicationLater implements ShouldQueue
{
    public function __construct(private Journal $journal)
    {
    }

    public function handle(PostPublished $event): void
    {
        $this->journal->record('queued listener for the post '.$event->post->id);
    }
}
