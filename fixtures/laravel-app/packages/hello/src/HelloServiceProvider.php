<?php

namespace Acme\Hello;

use Illuminate\Support\ServiceProvider;

class HelloServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('hello', static fn () => new Hello());
    }
}
