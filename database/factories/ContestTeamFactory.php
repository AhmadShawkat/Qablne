<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestTeam;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContestTeamFactory extends Factory
{
    protected $model = ContestTeam::class;

    public function definition(): array
    {
        return [
            'contest_id' => Contest::factory()->teamBased(),
            'name' => $this->faker->unique()->company(),
            'created_by' => User::factory(),
        ];
    }
}
