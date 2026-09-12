<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionLanguageTableSeeder extends Seeder
{
    public function run(): void
    {
        $cpQuestions = ['Two Sum Indices', 'First Occurrence in Sorted Array', 'Shortest Path in an Unweighted Graph'];
        $starters = [
            'python' => "def solve():\n    pass\n\nsolve()",
            'javascript' => "function solve(input) {\n  // TODO\n}\n\nsolve(require('fs').readFileSync(0, 'utf8'));",
            'cpp' => "#include <bits/stdc++.h>\nusing namespace std;\n\nint main() {\n    return 0;\n}",
        ];
        $rows = [];
        foreach ($cpQuestions as $title) {
            foreach ($starters as $language => $starter) {
                $rows[] = [
                    'question_id' => SeedLookup::question($title),
                    'language_id' => SeedLookup::language($language),
                    'driver_code' => null,
                    'starter_code' => $starter,
                ];
            }
        }

        $rows[] = [
            'question_id' => SeedLookup::question('Implement an Integer Stack'),
            'language_id' => SeedLookup::language('java'),
            'driver_code' => <<<'JAVA'
import java.util.*;
public class driver {
    public static void main(String[] args) {
        Scanner sc = new Scanner(System.in); Main s = new Main();
        int n = Integer.parseInt(sc.nextLine());
        for (int i = 0; i < n; i++) {
            String[] p = sc.nextLine().split(" ");
            switch (p[0]) {
                case "push" -> s.push(Integer.parseInt(p[1]));
                case "pop" -> System.out.println(s.pop());
                case "peek" -> System.out.println(s.peek());
                case "size" -> System.out.println(s.size());
                case "empty" -> System.out.println(s.isEmpty());
            }
        }
    }
}
JAVA,
            'starter_code' => 'public class Main { public void push(int x) {} public int pop() { return 0; } public int peek() { return 0; } public boolean isEmpty() { return true; } public int size() { return 0; } }',
        ];
        $rows[] = [
            'question_id' => SeedLookup::question('Design a Bank Account'),
            'language_id' => SeedLookup::language('java'),
            'driver_code' => <<<'JAVA'
import java.util.*;
public class driver {
    public static void main(String[] args) {
        Scanner sc = new Scanner(System.in); Main account = new Main();
        int n = Integer.parseInt(sc.nextLine());
        for (int i = 0; i < n; i++) {
            String[] p = sc.nextLine().split(" ");
            switch (p[0]) {
                case "deposit" -> account.deposit(Integer.parseInt(p[1]));
                case "withdraw" -> System.out.println(account.withdraw(Integer.parseInt(p[1])));
                case "balance" -> System.out.println(account.balance());
            }
        }
    }
}
JAVA,
            'starter_code' => 'public class Main { public void deposit(int amount) {} public boolean withdraw(int amount) { return false; } public int balance() { return 0; } }',
        ];

        DB::table('question_language')->insert($rows);
    }
}
