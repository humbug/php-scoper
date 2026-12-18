<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('app:closure', function (): void {
    $this->components->info('Closure command');
});
