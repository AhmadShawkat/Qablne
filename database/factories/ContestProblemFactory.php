<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestProblem;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContestProblemFactory extends Factory
{
    protected $model = ContestProblem::class;

    public function definition(): array
    {
        return [
            'contest_id' => Contest::factory(),
            'question_id' => Question::factory(),
            'alias' => 'A',
            'position' => 1,
            'points' => 1,
        ];
    }
}
