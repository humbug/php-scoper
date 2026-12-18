<?php

namespace App\Http\Controllers;

use App\Models\Post;

class PostController
{
    public function show(Post $post): string
    {
        return 'Post '.$post->id.': '.$post->title;
    }
}
