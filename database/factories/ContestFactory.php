<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContestFactory extends Factory
{
    protected $model = Contest::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'created_by' => User::factory(),
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(3),
            'freeze_minutes' => 0,
            'allow_virtual' => false,
            'is_team_based' => false,
            'penalty_per_wrong' => 20,
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'draft']);
    }

    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'published',
            'starts_at' => now()->subHours(4),
            'ends_at' => now()->subHour(),
        ]);
    }

    public function teamBased(): static
    {
        return $this->state(fn (array $attributes) => ['is_team_based' => true]);
    }

    public function ownedBy(int|User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $owner instanceof User ? $owner->id : $owner,
        ]);
    }
}
