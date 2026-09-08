<?php

namespace Database\Factories;

use App\Enums\GroupMemberStatus;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupMemberFactory extends Factory
{
    protected $model = GroupMember::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'user_id' => User::factory(),
            'status' => GroupMemberStatus::Pending->value,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_note' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GroupMemberStatus::Accepted->value,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GroupMemberStatus::Rejected->value,
        ]);
    }
}
