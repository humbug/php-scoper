<?php

use App\Models\Post;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

return static function () {
    Post::factory()->create();

    return [
        'factory of the model' => Factory::resolveFactoryName(Post::class),
        'model of the factory' => PostFactory::new()->modelName(),
        'posts' => Post::query()->orderBy('id')->pluck('title')->all(),
    ];
};
