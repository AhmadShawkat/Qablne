<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserSolvedQuestionFactory extends Factory
{
    protected $model = UserSolvedQuestion::class;

    public function definition(): array
    {
        return [
            'user_id'       => User::factory(),
            'question_id'   => Question::factory(),
            'submission_id' => Submission::factory(),
        ];
    }
}
