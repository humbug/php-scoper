<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    private static int $sequence = 0;

    public function definition(): array
    {
        ++self::$sequence;

        return [
            'name' => 'Factory user '.self::$sequence,
            'email' => 'factory'.self::$sequence.'@example.com',
        ];
    }
}
