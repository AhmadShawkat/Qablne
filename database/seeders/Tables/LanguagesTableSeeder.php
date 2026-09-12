<?php

namespace Database\Seeders\Tables;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguagesTableSeeder extends Seeder
{
    public function run(): void
    {
        Language::insert([
            ['piston_language' => 'python', 'display_name' => 'Python 3', 'version' => '3.12.0', 'source_file_name' => 'main.py', 'applicable_to' => 'both', 'is_active' => true],
            ['piston_language' => 'javascript', 'display_name' => 'JavaScript', 'version' => '20.11.1', 'source_file_name' => 'main.js', 'applicable_to' => 'both', 'is_active' => true],
            ['piston_language' => 'java', 'display_name' => 'Java', 'version' => '21.0.2', 'source_file_name' => 'Main.java', 'applicable_to' => 'both', 'is_active' => true],
            ['piston_language' => 'cpp', 'display_name' => 'C++', 'version' => '10.2.0', 'source_file_name' => 'main.cpp', 'applicable_to' => 'both', 'is_active' => true],
        ]);
    }
}
