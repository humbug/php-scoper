<?php

use App\Mail\Welcome;
use App\Models\User;
use App\Support\Html;

return static function () {
    $html = (new Welcome(User::query()->firstOrFail()))->render();

    return [
        'text of the HTML' => Html::toTextLines($html),
        'inlined styles' => str_contains($html, '<a href="http://localhost" class="button button-primary" target="_blank" rel="noopener" style="'),
    ];
};
