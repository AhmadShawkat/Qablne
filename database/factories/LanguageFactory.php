<?php

namespace Database\Factories;

use App\Models\Language;
use Illuminate\Database\Eloquent\Factories\Factory;

class LanguageFactory extends Factory
{
    protected $model = Language::class;

    public function definition(): array
    {
        $pistonLanguage = fake()->unique()->slug(1);

        return [
            'piston_language' => $pistonLanguage,
            'display_name' => ucfirst($pistonLanguage),
            'version' => fake()->numerify('##.#'),
            'source_file_name' => 'main.txt',
            'applicable_to' => 'both',
            'is_active' => true,
        ];
    }
}
