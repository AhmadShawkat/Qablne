<?php

namespace Database\Factories;

use App\Models\Coach;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CoachFactory extends Factory
{
    protected $model = Coach::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bio' => $this->faker->sentence(10),
            'codeforces_url' => 'https://codeforces.com/profile/'.$this->faker->userName(),
            'leetcode_url' => 'https://leetcode.com/'.$this->faker->userName(),
            'github_url' => 'https://github.com/'.$this->faker->userName(),
            'is_active' => true,
        ];
    }
}
