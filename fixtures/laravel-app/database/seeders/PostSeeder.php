<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        Post::query()->create([
            'title' => 'Seeded post '.(Post::query()->count() + 1),
        ]);
    }
}
