<?php

namespace Database\Factories;

use App\Models\Sheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SheetFactory extends Factory
{
    protected $model = Sheet::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->sentence(10),
            'visibility' => 'public',
            'created_by' => User::factory(),
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => 'private',
        ]);
    }

    public function ownedBy(int|User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $owner instanceof User ? $owner->id : $owner,
        ]);
    }
}
