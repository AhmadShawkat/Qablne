<?php

namespace Database\Seeders\Tables;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagsTableSeeder extends Seeder
{
    public function run(): void
    {
        Tag::insert(array_map(fn (string $name) => ['name' => $name], [
            'arrays', 'binary-search', 'dynamic-programming', 'graphs', 'greedy',
            'hash-table', 'oop', 'sorting', 'sql', 'two-pointers',
        ]));
    }
}
