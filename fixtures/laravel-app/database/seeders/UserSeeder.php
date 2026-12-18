<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $number = User::query()->count() + 1;

        $user = User::query()->create([
            'name' => 'Seeded user '.$number,
            'email' => 'seeded'.$number.'@example.com',
        ]);

        Post::query()->create([
            'user_id' => $user->id,
            'title' => 'Seeded post '.$number,
        ]);
    }
}
