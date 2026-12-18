<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    private static int $sequence = 0;

    public function definition(): array
    {
        ++self::$sequence;

        return [
            'user_id' => User::factory(),
            'title' => 'Factory post '.self::$sequence,
        ];
    }
}
