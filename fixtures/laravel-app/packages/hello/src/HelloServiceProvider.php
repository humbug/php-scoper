<?php

namespace Acme\Hello;

use Acme\Hello\Console\HelloCommand;
use Illuminate\Support\ServiceProvider;

class HelloServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('hello', static fn () => new Hello());
        $this->app->alias('hello', Hello::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'hello');
        $this->commands([HelloCommand::class]);
    }
}
