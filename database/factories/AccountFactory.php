<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'platform_name' => fake()->unique()->domainWord(),
            'username' => fake()->safeEmail(),
            'password' => fake()->password(10, 20),
        ];
    }
}
