<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'title'       => fake()->sentence(4),
            'question_type' => 'cp',
            'statement'   => fake()->paragraph(3),
            'difficulty'  => fake()->randomElement(['easy', 'medium', 'hard']),
            'time_limit_ms' => 3000,
            'memory_limit_mb' => 256,
        ];
    }

    public function oop(): static
    {
        return $this->state(fn (array $attributes) => [
            'question_type' => 'oop',
            'driver_code'   => 'class Driver { public static void main(String[] args) { /* harness */ } }',
        ]);
    }

    public function sql(): static
    {
        return $this->state(fn (array $attributes) => [
            'question_type' => 'sql',
            'schema_sql'    => 'CREATE TABLE users (id INT, name VARCHAR(100)); INSERT INTO users VALUES (1, \'John\');',
        ]);
    }
}
