<?php

namespace Acme\Ignored;

use Illuminate\Support\ServiceProvider;

class IgnoredServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance('ignored', true);
    }
}
