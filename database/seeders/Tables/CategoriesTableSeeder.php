<?php

namespace Database\Seeders\Tables;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoriesTableSeeder extends Seeder
{
    public function run(): void
    {
        Category::insert(array_map(fn (string $name) => ['name' => $name], [
            'Algorithms', 'Data Structures', 'Dynamic Programming', 'Graphs',
            'Object-Oriented Programming', 'SQL', 'System Design', 'Backend Development',
        ]));
    }
}
