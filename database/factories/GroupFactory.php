<?php

namespace Database\Factories;

use App\Enums\GroupJoinPolicy;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->sentence(10),
            'created_by' => User::factory(),
            'visibility' => 'public',
            'join_policy' => GroupJoinPolicy::ApprovalRequired->value,
            'registration_opens_at' => null,
            'registration_closes_at' => null,
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => 'private',
        ]);
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'join_policy' => GroupJoinPolicy::Open->value,
        ]);
    }

    public function ownedBy(int|User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $owner instanceof User ? $owner->id : $owner,
        ]);
    }
}
