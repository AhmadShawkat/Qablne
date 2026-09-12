<?php

namespace Database\Seeders\Tables;

use App\Models\Question;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class QuestionsTableSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'input_format' => null,
            'output_format' => null,
            'schema_sql' => null,
            'is_ordered' => false,
            'source_url' => null,
        ];

        Question::insert(array_map(fn (array $row) => array_merge($defaults, $row), [
            [
                'title' => 'Two Sum Indices',
                'question_type' => 'cp',
                'statement' => 'Given an array of integers and a target, print the zero-based indices of two values whose sum equals the target.',
                'constraints' => "2 <= n <= 100000\nExactly one valid answer exists.",
                'input_format' => "The first line contains n and target.\nThe second line contains n integers.",
                'output_format' => 'Print the two zero-based indices in increasing order.',
                'time_limit_ms' => 2000,
                'memory_limit_mb' => 256,
                'difficulty' => 'easy',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('qablne@gmail.com'),
            ],
            [
                'title' => 'First Occurrence in Sorted Array',
                'question_type' => 'cp',
                'statement' => 'Find the first index of a target in a sorted array, or print -1 when it is absent.',
                'constraints' => "1 <= n <= 200000\nThe array is sorted in non-decreasing order.",
                'input_format' => "The first line contains n and target.\nThe second line contains n integers.",
                'output_format' => 'Print one integer: the first matching index or -1.',
                'time_limit_ms' => 2000,
                'memory_limit_mb' => 256,
                'difficulty' => 'medium',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('coach@example.com'),
            ],
            [
                'title' => 'Shortest Path in an Unweighted Graph',
                'question_type' => 'cp',
                'statement' => 'Given an undirected unweighted graph, print the minimum number of edges from vertex 1 to vertex n, or -1 if unreachable.',
                'constraints' => "2 <= n <= 200000\n0 <= m <= 300000",
                'input_format' => 'The first line contains n and m, followed by m lines containing an edge u v.',
                'output_format' => 'Print the shortest distance from 1 to n, or -1.',
                'time_limit_ms' => 2000,
                'memory_limit_mb' => 256,
                'difficulty' => 'hard',
                'visibility' => 'private',
                'created_by' => SeedLookup::user('coach@example.com'),
            ],
            [
                'title' => 'Implement an Integer Stack',
                'question_type' => 'oop',
                'statement' => 'Implement public class Main with push, pop, peek, isEmpty, and size methods. A hidden Java driver reads commands and calls your methods.',
                'constraints' => "1 <= commands <= 1000\npop and peek are only called on a non-empty stack.",
                'time_limit_ms' => 3000,
                'memory_limit_mb' => 256,
                'difficulty' => 'easy',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('qablne@gmail.com'),
            ],
            [
                'title' => 'Design a Bank Account',
                'question_type' => 'oop',
                'statement' => 'Implement public class Main with deposit, withdraw, and balance methods. The balance starts at zero and cannot become negative.',
                'constraints' => "1 <= commands <= 1000\nThe balance fits in a 32-bit integer.",
                'time_limit_ms' => 3000,
                'memory_limit_mb' => 256,
                'difficulty' => 'easy',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('qablne@gmail.com'),
            ],
            [
                'title' => 'Top Engineering Salaries',
                'question_type' => 'sql',
                'statement' => 'Return the name and salary of every Engineering employee, ordered by salary from highest to lowest.',
                'constraints' => 'Return exactly the columns name and salary.',
                'schema_sql' => "CREATE TABLE employees (id INTEGER, name TEXT, department TEXT, salary INTEGER);\nINSERT INTO employees VALUES (1, 'Ada', 'Engineering', 9500), (2, 'Lin', 'Sales', 6000), (3, 'Sam', 'Engineering', 8000), (4, 'Ravi', 'Engineering', 11000);",
                'is_ordered' => true,
                'time_limit_ms' => 3000,
                'memory_limit_mb' => 256,
                'difficulty' => 'easy',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('qablne@gmail.com'),
            ],
            [
                'title' => 'High-Value Customers',
                'question_type' => 'sql',
                'statement' => 'Return each customer and total order amount where total spending is greater than 100.',
                'constraints' => 'Return exactly customer and total. Row order does not matter.',
                'schema_sql' => "CREATE TABLE orders (id INTEGER, customer TEXT, amount INTEGER);\nINSERT INTO orders VALUES (1, 'Ada', 50), (2, 'Ada', 80), (3, 'Lin', 40), (4, 'Sam', 200), (5, 'Lin', 30);",
                'is_ordered' => false,
                'time_limit_ms' => 3000,
                'memory_limit_mb' => 256,
                'difficulty' => 'medium',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('qablne@gmail.com'),
            ],
        ]));
    }
}
