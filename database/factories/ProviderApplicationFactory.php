<?php

namespace Database\Factories;

use App\Enums\ProviderApplicationStatus;
use App\Models\ProviderApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderApplicationFactory extends Factory
{
    protected $model = ProviderApplication::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'user']),
            'country_id' => null,
            'phone_number' => $this->faker->numerify('#########'),
            'headline' => $this->faker->sentence(4),
            'biography' => $this->faker->paragraph(),
            'hour_price' => $this->faker->randomFloat(2, 20, 200),
            'currency' => 'USD',
            'timezone' => 'UTC',
            'years_experience' => $this->faker->numberBetween(1, 20),
            'is_active' => true,
            'category_ids' => [],
            'status' => ProviderApplicationStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_note' => null,
        ];
    }
}
