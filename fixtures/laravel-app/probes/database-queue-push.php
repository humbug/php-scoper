<?php

use App\Jobs\RecordJob;
use Illuminate\Support\Facades\DB;

return static function () {
    RecordJob::dispatch('first');
    RecordJob::dispatch('second');
    RecordJob::dispatch('third');

    return [
        'pending jobs' => DB::table('jobs')
            ->orderBy('id')
            ->pluck('payload')
            ->map(static fn (string $payload) => json_decode($payload, true)['job'])
            ->all(),
    ];
};
