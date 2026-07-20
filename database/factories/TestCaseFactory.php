<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\TestCase;
use Illuminate\Database\Eloquent\Factories\Factory;

class TestCaseFactory extends Factory
{
    protected $model = TestCase::class;

    public function definition(): array
    {
        return [
            'question_id'      => Question::factory(),
            'input'            => $this->faker->sentence(),
            'expected_output'  => $this->faker->sentence(),
            'expected_result'  => null,  // for CP/OOP test cases, expected_result is null
            'is_sample'        => $this->faker->boolean(20), // 20% chance sample
        ];
    }
}
