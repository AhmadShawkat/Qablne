<?php

namespace Database\Seeders;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Models\Language;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 2 OOP (Java, Piston-graded) and 2 SQL (in-app SQLite-graded) example
 * questions with driver harnesses and test cases.
 *
 * Idempotent: keyed on question title, wipes and rebuilds each question's test
 * cases and language rows on every run. Safe to re-run.
 *
 * OOP grading contract for Java on this platform:
 *   - The student file is saved as `Main.java`, so the student class MUST be
 *     `public class Main` (a public class must match its filename).
 *   - The admin driver is sent as `driver.java` and Piston runs its `driver`
 *     class, so the harness MUST be `public class driver` with `main`, and it
 *     references the student's class directly as `Main` (same compile unit).
 */
class QuestionContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'qablne@gmail.com')->first()
            ?? User::where('role', 'admin')->first();

        if ($admin === null) {
            $this->command?->warn('QuestionContentSeeder skipped: no admin user found (run AdminUserSeeder first).');

            return;
        }

        $java = Language::where('piston_language', 'java')->where('is_active', true)->first();

        if ($java === null) {
            $this->command?->warn('QuestionContentSeeder skipped: Java runtime not synced (run `php artisan languages:sync`).');

            return;
        }

        DB::transaction(function () use ($admin, $java): void {
            $this->seedStackOop($admin->id, $java->id);
            $this->seedBankAccountOop($admin->id, $java->id);
            $this->seedEngineeringSalariesSql($admin->id);
            $this->seedCustomerTotalsSql($admin->id);
        });

        $this->command?->info('Seeded 2 OOP + 2 SQL example questions.');
    }

    // ─── OOP #1: Integer Stack ───────────────────────────────────────────

    private function seedStackOop(int $adminId, int $javaId): void
    {
        $question = $this->upsertQuestion([
            'title' => 'Implement an Integer Stack',
            'question_type' => QuestionsType::Oop->value,
            'difficulty' => QuestionsDifficulty::Easy->value,
            'time_limit_ms' => 3000,
            'memory_limit_mb' => 256,
            'created_by' => $adminId,
            'statement' => <<<'TXT'
Implement a last-in-first-out (LIFO) stack of integers as a `public class Main`
with the following methods:

- `void push(int x)` — push x onto the stack.
- `int pop()` — remove and return the top element.
- `int peek()` — return the top element without removing it.
- `boolean isEmpty()` — true if the stack has no elements.
- `int size()` — the number of elements on the stack.

A hidden driver reads a list of commands from standard input and calls your
methods. The command protocol is:

The first line is an integer N — the number of commands. Each of the next N
lines is one of: `push X`, `pop`, `peek`, `size`, or `empty`. For `pop`,
`peek`, `size` and `empty` the driver prints the returned value on its own line
(`empty` prints `true`/`false`). `push` prints nothing.
TXT,
            'constraints' => "1 <= N <= 1000\n-10^9 <= X <= 10^9\npop/peek are only called on a non-empty stack.",
        ]);

        $starter = <<<'JAVA'
import java.util.*;

public class Main {
    // TODO: implement an integer stack.
    public void push(int x) { }
    public int pop() { return 0; }
    public int peek() { return 0; }
    public boolean isEmpty() { return true; }
    public int size() { return 0; }
}
JAVA;

        $driver = <<<'JAVA'
import java.util.*;

public class driver {
    public static void main(String[] args) {
        Scanner sc = new Scanner(System.in);
        Main s = new Main();
        int n = Integer.parseInt(sc.nextLine().trim());
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < n; i++) {
            String[] p = sc.nextLine().trim().split("\\s+");
            switch (p[0]) {
                case "push":  s.push(Integer.parseInt(p[1])); break;
                case "pop":   sb.append(s.pop()).append('\n'); break;
                case "peek":  sb.append(s.peek()).append('\n'); break;
                case "size":  sb.append(s.size()).append('\n'); break;
                case "empty": sb.append(s.isEmpty()).append('\n'); break;
            }
        }
        System.out.print(sb);
    }
}
JAVA;

        $this->setLanguage($question, $javaId, $driver, $starter);

        $this->setTestCases($question, [
            // sample (shown on the problem page + used by the Run button)
            [
                'input' => "7\npush 1\npush 2\npush 3\nsize\npop\npeek\nempty",
                'expected_output' => "3\n3\n2\nfalse",
                'is_sample' => true,
            ],
            // hidden grading case
            [
                'input' => "5\npush 10\npush 20\npop\npop\nempty",
                'expected_output' => "20\n10\ntrue",
                'is_sample' => false,
            ],
        ]);
    }

    // ─── OOP #2: Bank Account ────────────────────────────────────────────

    private function seedBankAccountOop(int $adminId, int $javaId): void
    {
        $question = $this->upsertQuestion([
            'title' => 'Design a Bank Account',
            'question_type' => QuestionsType::Oop->value,
            'difficulty' => QuestionsDifficulty::Easy->value,
            'time_limit_ms' => 3000,
            'memory_limit_mb' => 256,
            'created_by' => $adminId,
            'statement' => <<<'TXT'
Model a simple bank account as a `public class Main`. The balance starts at 0
and must never go negative. Implement:

- `void deposit(int amount)` — add amount to the balance.
- `boolean withdraw(int amount)` — if amount <= balance, subtract it and return
  true; otherwise leave the balance unchanged and return false.
- `int balance()` — return the current balance.

A hidden driver reads commands from standard input. The first line is an integer
N. Each of the next N lines is one of: `deposit X`, `withdraw X`, or `balance`.
The driver prints the boolean returned by `withdraw` and the value returned by
`balance`, each on its own line; `deposit` prints nothing.
TXT,
            'constraints' => "1 <= N <= 1000\n0 <= amount <= 10^9\nThe balance always fits in a 32-bit integer.",
        ]);

        $starter = <<<'JAVA'
public class Main {
    // TODO: implement a bank account with a non-negative balance.
    public void deposit(int amount) { }
    public boolean withdraw(int amount) { return false; }
    public int balance() { return 0; }
}
JAVA;

        $driver = <<<'JAVA'
import java.util.*;

public class driver {
    public static void main(String[] args) {
        Scanner sc = new Scanner(System.in);
        Main acct = new Main();
        int n = Integer.parseInt(sc.nextLine().trim());
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < n; i++) {
            String[] p = sc.nextLine().trim().split("\\s+");
            switch (p[0]) {
                case "deposit":  acct.deposit(Integer.parseInt(p[1])); break;
                case "withdraw": sb.append(acct.withdraw(Integer.parseInt(p[1]))).append('\n'); break;
                case "balance":  sb.append(acct.balance()).append('\n'); break;
            }
        }
        System.out.print(sb);
    }
}
JAVA;

        $this->setLanguage($question, $javaId, $driver, $starter);

        $this->setTestCases($question, [
            [
                'input' => "5\ndeposit 100\nwithdraw 30\nbalance\nwithdraw 100\nbalance",
                'expected_output' => "true\n70\nfalse\n70",
                'is_sample' => true,
            ],
            [
                'input' => "4\ndeposit 50\nwithdraw 60\ndeposit 20\nbalance",
                'expected_output' => "false\n70",
                'is_sample' => false,
            ],
        ]);
    }

    // ─── SQL #1: Engineering salaries (ordered) ──────────────────────────

    private function seedEngineeringSalariesSql(int $adminId): void
    {
        $question = $this->upsertQuestion([
            'title' => 'Top Engineering Salaries',
            'question_type' => QuestionsType::Sql->value,
            'difficulty' => QuestionsDifficulty::Easy->value,
            'is_ordered' => true,
            'created_by' => $adminId,
            'statement' => <<<'TXT'
The `employees` table has columns `id`, `name`, `department` and `salary`.

Write a query that returns the `name` and `salary` of every employee in the
`Engineering` department, ordered by `salary` from highest to lowest.
TXT,
            'constraints' => 'Return exactly the columns name and salary, in descending salary order.',
            'schema_sql' => <<<'SQL'
CREATE TABLE employees (id INTEGER, name TEXT, department TEXT, salary INTEGER);
INSERT INTO employees (id, name, department, salary) VALUES
  (1, 'Ada',  'Engineering',  9500),
  (2, 'Lin',  'Sales',        6000),
  (3, 'Sam',  'Engineering',  8000),
  (4, 'Ravi', 'Engineering', 11000),
  (5, 'Mia',  'Sales',        7000);
SQL,
        ]);

        // For SQL the schema and query are fixed, so every case evaluates
        // identically; one sample + one hidden case is enough for both the Run
        // button and grading.
        $expected = [
            ['name' => 'Ravi', 'salary' => 11000],
            ['name' => 'Ada', 'salary' => 9500],
            ['name' => 'Sam', 'salary' => 8000],
        ];

        $this->setTestCases($question, [
            ['expected_result' => $expected, 'is_sample' => true],
            ['expected_result' => $expected, 'is_sample' => false],
        ]);
    }

    // ─── SQL #2: Customer totals (unordered, aggregation) ────────────────

    private function seedCustomerTotalsSql(int $adminId): void
    {
        $question = $this->upsertQuestion([
            'title' => 'High-Value Customers',
            'question_type' => QuestionsType::Sql->value,
            'difficulty' => QuestionsDifficulty::Medium->value,
            'is_ordered' => false,
            'created_by' => $adminId,
            'statement' => <<<'TXT'
The `orders` table has columns `id`, `customer` and `amount`.

Write a query that returns each `customer` together with their total order
amount aliased as `total`, but only for customers whose total spending is
strictly greater than 100. The rows may be returned in any order.
TXT,
            'constraints' => 'Return exactly the columns customer and total (SUM of amount). Row order does not matter.',
            'schema_sql' => <<<'SQL'
CREATE TABLE orders (id INTEGER, customer TEXT, amount INTEGER);
INSERT INTO orders (id, customer, amount) VALUES
  (1, 'Ada', 50),
  (2, 'Ada', 80),
  (3, 'Lin', 40),
  (4, 'Sam', 200),
  (5, 'Lin', 30);
SQL,
        ]);

        $expected = [
            ['customer' => 'Ada', 'total' => 130],
            ['customer' => 'Sam', 'total' => 200],
        ];

        $this->setTestCases($question, [
            ['expected_result' => $expected, 'is_sample' => true],
            ['expected_result' => $expected, 'is_sample' => false],
        ]);
    }

    // ─── helpers ─────────────────────────────────────────────────────────

    private function upsertQuestion(array $attributes): Question
    {
        return Question::updateOrCreate(
            ['title' => $attributes['title']],
            $attributes
        );
    }

    private function setLanguage(Question $question, int $languageId, string $driverCode, string $starterCode): void
    {
        $question->questionLanguages()->delete();
        $question->questionLanguages()->create([
            'language_id' => $languageId,
            'driver_code' => $driverCode,
            'starter_code' => $starterCode,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $cases
     */
    private function setTestCases(Question $question, array $cases): void
    {
        $question->testCases()->delete();

        foreach ($cases as $case) {
            $question->testCases()->create($case);
        }
    }
}
