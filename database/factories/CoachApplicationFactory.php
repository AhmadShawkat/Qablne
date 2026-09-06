<?php

namespace Database\Factories;

use App\Enums\CoachApplicationStatus;
use App\Models\CoachApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CoachApplicationFactory extends Factory
{
    protected $model = CoachApplication::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'user']),
            'motivation' => $this->faker->paragraph(),
            'bio' => $this->faker->sentence(10),
            'codeforces_url' => 'https://codeforces.com/profile/'.$this->faker->userName(),
            'leetcode_url' => 'https://leetcode.com/'.$this->faker->userName(),
            'github_url' => 'https://github.com/'.$this->faker->userName(),
            'category_ids' => [],
            'status' => CoachApplicationStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_note' => null,
        ];
    }
}
