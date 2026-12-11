<?php

use App\Models\User;
use App\Notifications\PostLiked;
use App\Services\Journal;
use App\Support\Html;
use Illuminate\Foundation\Application;

return static function (Application $app) {
    $user = User::query()->firstOrFail();
    $html = (string) (new PostLiked())->toMail($user)->render();

    $user->notify(new PostLiked());

    return [
        'text of the HTML' => Html::toTextLines($html),
        'journal' => $app->make(Journal::class)->flush(),
    ];
};
