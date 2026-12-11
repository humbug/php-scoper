<?php

use App\Events\PostPublished;
use App\Jobs\RecordJob;
use App\Mail\Welcome;
use App\Models\Post;
use App\Models\User;
use App\Services\Journal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

return static function () {
    [$firstPost, $secondPost] = Post::query()->orderBy('id')->limit(2)->get()->all();

    RecordJob::dispatch($firstPost, 'first');
    RecordJob::dispatch($secondPost, 'second');
    dispatch(function (Journal $journal) use ($secondPost): void {
        $journal->record('closure job for the post '.$secondPost->id);
    });
    PostPublished::dispatch($firstPost);
    Mail::to('user@example.com')->queue(new Welcome(User::query()->firstOrFail()));

    return [
        'pending jobs' => DB::table('jobs')
            ->orderBy('id')
            ->pluck('payload')
            ->map(static fn (string $payload) => json_decode($payload, true)['job'])
            ->all(),
    ];
};
