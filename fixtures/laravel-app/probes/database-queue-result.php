<?php

use App\Services\Journal;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

return static fn (Application $app) => [
    'pending jobs' => DB::table('jobs')->count(),
    'failed jobs' => DB::table('failed_jobs')
        ->pluck('exception')
        ->map(static fn (string $exception) => strtok($exception, "\n"))
        ->all(),
    'journal' => $app->make(Journal::class)->flush(),
];
