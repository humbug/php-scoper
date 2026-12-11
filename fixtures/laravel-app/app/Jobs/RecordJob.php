<?php

namespace App\Jobs;

use App\Models\Post;
use App\Services\Journal;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Post $post,
        public string $label,
    ) {
    }

    public function handle(Journal $journal): void
    {
        $journal->record('job '.$this->label.' for the post '.$this->post->id);
    }
}
