<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'question_id' => Question::factory(),
            'language'    => $this->faker->randomElement(['python', 'java', 'cpp']),
            'source_code' => $this->faker->text(200),
        ];
    }
}
