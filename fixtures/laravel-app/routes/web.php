<?php

use App\Http\Controllers\PostController;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => 'Closure route')->name('home');

Route::get('/posts/{post}', [PostController::class, 'show']);

Route::get('/alias', fn () => \Str::upper('alias in a route').', '.(\Route::has('home') ? 'route found' : 'route not found'));

Route::get('/views/{name}', function (string $name) {
    $user = User::query()->firstOrFail();

    auth()->login($user);

    return view('pages.'.$name, [
        'user' => $user,
        'ownPost' => Post::query()->whereBelongsTo($user)->firstOrFail(),
        'otherPost' => Post::query()->where('user_id', '!=', $user->id)->firstOrFail(),
    ]);
});

Route::get('/error', fn () => throw new RuntimeException('Error thrown by a route'));
