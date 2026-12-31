<?php

use App\Jobs\RecordJob;
use App\Journal;

return static function () {
    RecordJob::dispatch('dispatched on the sync queue');

    return Journal::flush();
};
