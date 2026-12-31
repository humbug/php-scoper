<?php

use App\Journal;
use Illuminate\Support\Facades\DB;

return static fn () => [
    'pending jobs' => DB::table('jobs')->count(),
    'failed jobs' => DB::table('failed_jobs')
        ->pluck('exception')
        ->map(static fn (string $exception) => strtok($exception, "\n"))
        ->all(),
    'journal' => Journal::flush(),
];
