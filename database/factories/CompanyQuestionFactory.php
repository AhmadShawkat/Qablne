<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyQuestion;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyQuestionFactory extends Factory
{
    protected $model = CompanyQuestion::class;

    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'question_id' => Question::factory(),
        ];
    }
}
