<?php

namespace App\Providers;

use App\Services\Journal;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            Journal::class,
            static fn () => new Journal(storage_path('app/journal.txt')),
        );
    }

    public function boot(): void
    {
        Event::listen(
            static fn (MessageSent $event) => app(Journal::class)->record('mail "'.$event->message->getSubject().'" sent'),
        );
    }
}
