<?php

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'bio'          => fake()->sentence(),
            'photo_path'   => null,
            'linkedin_url' => 'https://linkedin.com/in/' . fake()->userName(),
            'github_url'   => 'https://github.com/' . fake()->userName(),
        ];
    }
}
