<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'question_type' => 'cp',
            'statement' => fake()->paragraph(3),
            'difficulty' => fake()->randomElement(['easy', 'medium', 'hard']),
            'visibility' => 'public',
            'time_limit_ms' => 3000,
            'memory_limit_mb' => 256,
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => [
            'visibility' => 'private',
        ]);
    }

    public function authoredBy(int|User $author): static
    {
        return $this->state(fn (array $attributes) => [
            'created_by' => $author instanceof User ? $author->id : $author,
        ]);
    }

    public function oop(): static
    {
        return $this->state(fn (array $attributes) => [
            'question_type' => 'oop',
        ]);
    }

    public function sql(): static
    {
        return $this->state(fn (array $attributes) => [
            'question_type' => 'sql',
            'schema_sql' => 'CREATE TABLE users (id INT, name VARCHAR(100)); INSERT INTO users VALUES (1, \'John\');',
        ]);
    }
}
