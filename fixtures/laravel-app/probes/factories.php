<?php

use App\Models\Post;
use App\Models\User;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

return static function () {
    $user = User::factory()->has(Post::factory()->count(2))->create();

    return [
        'factory of the model' => Factory::resolveFactoryName(Post::class),
        'model of the factory' => PostFactory::new()->modelName(),
        'user' => $user->name,
        'posts' => $user->posts->pluck('title')->all(),
    ];
};
