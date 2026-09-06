<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContestParticipantFactory extends Factory
{
    protected $model = ContestParticipant::class;

    public function definition(): array
    {
        return [
            'contest_id' => Contest::factory(),
            'user_id' => User::factory(),
            'team_id' => null,
            'type' => 'individual',
            'virtual_started_at' => null,
        ];
    }
}
