<?php

namespace Database\Seeders\Tables;

use App\Models\TestCase;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class TestCasesTableSeeder extends Seeder
{
    public function run(): void
    {
        $cases = [
            'Two Sum Indices' => [["4 9\n2 7 11 15", '0 1', null], ["3 6\n3 2 3", '0 2', null]],
            'First Occurrence in Sorted Array' => [["6 2\n1 2 2 2 4 8", '1', null], ["5 7\n1 3 5 9 11", '-1', null]],
            'Shortest Path in an Unweighted Graph' => [["5 5\n1 2\n2 5\n1 3\n3 4\n4 5", '2', null], ["4 1\n1 2", '-1', null]],
            'Implement an Integer Stack' => [["7\npush 1\npush 2\npush 3\nsize\npop\npeek\nempty", "3\n3\n2\nfalse", null], ["5\npush 10\npush 20\npop\npop\nempty", "20\n10\ntrue", null]],
            'Design a Bank Account' => [["5\ndeposit 100\nwithdraw 30\nbalance\nwithdraw 100\nbalance", "true\n70\nfalse\n70", null], ["4\ndeposit 50\nwithdraw 60\ndeposit 20\nbalance", "false\n70", null]],
            'Top Engineering Salaries' => [[null, null, [['name' => 'Ravi', 'salary' => 11000], ['name' => 'Ada', 'salary' => 9500], ['name' => 'Sam', 'salary' => 8000]]], [null, null, [['name' => 'Ravi', 'salary' => 11000], ['name' => 'Ada', 'salary' => 9500], ['name' => 'Sam', 'salary' => 8000]]]],
            'High-Value Customers' => [[null, null, [['customer' => 'Ada', 'total' => 130], ['customer' => 'Sam', 'total' => 200]]], [null, null, [['customer' => 'Ada', 'total' => 130], ['customer' => 'Sam', 'total' => 200]]]],
        ];

        foreach ($cases as $title => $questionCases) {
            foreach ($questionCases as $index => [$input, $output, $result]) {
                TestCase::create([
                    'question_id' => SeedLookup::question($title),
                    'input' => $input,
                    'expected_output' => $output,
                    'expected_result' => $result,
                    'is_sample' => $index === 0,
                ]);
            }
        }
    }
}
