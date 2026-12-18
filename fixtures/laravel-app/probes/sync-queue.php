<?php

use App\Events\PostPublished;
use App\Jobs\RecordJob;
use App\Models\Post;
use App\Services\Journal;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Bus;

return static function (Application $app) {
    $journal = $app->make(Journal::class);
    $post = Post::query()->firstOrFail();

    RecordJob::dispatch($post, 'dispatched');
    dispatch(function (Journal $journal) use ($post): void {
        $journal->record('closure job for the post '.$post->id);
    });
    Bus::chain([new RecordJob($post, 'chained 1'), new RecordJob($post, 'chained 2')])->dispatch();
    PostPublished::dispatch($post);

    return $journal->flush();
};
