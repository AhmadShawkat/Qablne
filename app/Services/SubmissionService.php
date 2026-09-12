<?php

namespace App\Services;

use App\Enums\QuestionsType;
use App\Enums\SubmissionStatus;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\TestCase;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubmissionService extends BaseService
{
    protected string $model = Submission::class;

    public function __construct(
        private readonly PistonService $pistonService,
        private readonly SqlExecutionService $sqlExecutionService
    ) {
        parent::__construct();
    }

    public function getGlobalFeed(
        array $filters,
        User $user,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Submission::query()
            ->whereHas('question', fn (Builder $query) => $query->visibleTo($user))
            ->with([
                'user:id,name',
                'question:id,title,question_type,visibility,created_by',
                'language:id,piston_language,display_name',
            ]);

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search) {
                $query->whereHas('question', fn (Builder $question) => $question
                    ->where('title', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn (Builder $account) => $account
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        $query
            ->when(filled($filters['question_id'] ?? null), fn (Builder $query) => $query
                ->where('question_id', $filters['question_id']))
            ->when(filled($filters['type'] ?? null), fn (Builder $query) => $query
                ->whereHas('question', fn (Builder $question) => $question
                    ->where('question_type', $filters['type'])))
            ->when(filled($filters['status'] ?? null), fn (Builder $query) => $query
                ->where('status', $filters['status']))
            ->when(filled($filters['language'] ?? null), fn (Builder $query) => $query
                ->whereHas('language', fn (Builder $language) => $language
                    ->where('piston_language', $filters['language'])))
            ->when(filled($filters['user_id'] ?? null), fn (Builder $query) => $query
                ->where('user_id', $filters['user_id']))
            ->when(($filters['mine'] ?? false) === true, fn (Builder $query) => $query
                ->where('user_id', $user->id))
            ->when(filled($filters['date_from'] ?? null), fn (Builder $query) => $query
                ->whereDate('created_at', '>=', $filters['date_from']))
            ->when(filled($filters['date_to'] ?? null), fn (Builder $query) => $query
                ->whereDate('created_at', '<=', $filters['date_to']));

        $submissions = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $solvedQuestionIds = UserSolvedQuestion::query()
            ->where('user_id', $user->id)
            ->whereIn('question_id', $submissions->getCollection()->pluck('question_id')->unique())
            ->pluck('question_id')
            ->flip();

        $submissions->getCollection()->each(function (Submission $submission) use ($solvedQuestionIds, $user) {
            $submission->setAttribute('can_view_source',
                $user->isAdmin()
                || $submission->user_id === $user->id
                || $submission->question?->created_by === $user->id
                || $solvedQuestionIds->has($submission->question_id)
            );
        });

        return $submissions;
    }

    public function create(array $data): Submission
    {
        $data['user_id'] = auth()->id();

        /** @var Submission $submission */
        $submission = parent::create($data);

        return $submission->refresh();
    }

    public function grade(Submission $submission): Submission
    {
        $submission->refresh();

        if ($submission->status->isFinal()) {
            return $submission;
        }

        $submission->loadMissing(['language', 'question']);

        $testCases = $submission->question->testCases()
            ->orderBy('id')
            ->get();

        if ($testCases->isEmpty()) {
            throw new RuntimeException('Question has no test cases configured.');
        }

        $submission->update([
            'status' => SubmissionStatus::Running,
            'failed_test_case_id' => null,
            'time_ms' => null,
            'memory_kb' => null,
            'stderr' => null,
        ]);

        $result = $this->evaluateForType(
            $submission->question,
            $submission->language,
            $submission->language_id,
            $submission->source_code,
            $testCases
        );

        if ($result['status'] !== SubmissionStatus::Accepted) {
            return $this->finish(
                $submission,
                $result['status'],
                $result['failed_test_case_id'],
                $result['time_ms'],
                $result['memory_kb'],
                in_array($result['status'], [
                    SubmissionStatus::CompileError,
                    SubmissionStatus::RuntimeError,
                    SubmissionStatus::Tle,
                    SubmissionStatus::Mle,
                ], true) ? $result['stderr'] : null
            );
        }

        return DB::transaction(function () use ($submission, $result): Submission {
            $submission->update([
                'status' => SubmissionStatus::Accepted,
                'failed_test_case_id' => null,
                'time_ms' => $result['time_ms'],
                'memory_kb' => $result['memory_kb'],
                'stderr' => null,
            ]);

            UserSolvedQuestion::firstOrCreate(
                [
                    'user_id' => $submission->user_id,
                    'question_id' => $submission->question_id,
                ],
                ['submission_id' => $submission->id]
            );

            return $submission->refresh();
        });
    }

    /**
     * Execute only the public sample cases without creating a submission or progress.
     *
     * @return array<string, mixed>
     */
    public function runSamples(Question $question, ?int $languageId, string $sourceCode): array
    {
        $testCases = $question->testCases()
            ->sample()
            ->orderBy('id')
            ->get();

        if ($testCases->isEmpty()) {
            throw new RuntimeException('Question has no sample test cases configured.');
        }

        if ($question->question_type === QuestionsType::Sql) {
            return array_merge([
                'question_id' => (int) $question->id,
                'language_id' => null,
            ], $this->evaluateSqlCases($question, $sourceCode, $testCases));
        }

        $questionLanguage = $question->questionLanguages()
            ->with('language')
            ->where('language_id', $languageId)
            ->firstOrFail();

        $driverCode = $question->question_type === QuestionsType::Oop
            ? $questionLanguage->driver_code
            : null;

        return array_merge([
            'question_id' => (int) $question->id,
            'language_id' => (int) $questionLanguage->language->id,
        ], $this->evaluateCases(
            $question,
            $questionLanguage->language,
            $sourceCode,
            $testCases,
            $driverCode
        ));
    }

    private function finish(
        Submission $submission,
        SubmissionStatus $status,
        ?int $failedTestCaseId,
        ?int $timeMs,
        ?int $memoryKb,
        ?string $stderr = null
    ): Submission {
        $submission->update([
            'status' => $status,
            'failed_test_case_id' => $failedTestCaseId,
            'time_ms' => $timeMs,
            'memory_kb' => $memoryKb,
            'stderr' => $stderr,
        ]);

        return $submission->refresh();
    }

    private function stageFailed(array $stage): bool
    {
        return ($stage['status'] ?? null) !== null
            || ($stage['signal'] ?? null) !== null
            || (int) ($stage['code'] ?? 0) !== 0;
    }

    private function memoryLimitExceeded(Question $question, array $run): bool
    {
        $message = strtolower((string) ($run['message'] ?? ''));
        $limitBytes = (int) ($question->memory_limit_mb ?? 256) * 1024 * 1024;

        return str_contains($message, 'memory')
            || (($run['status'] ?? null) === 'SG'
                && (int) ($run['memory'] ?? 0) >= $limitBytes);
    }

    private function stageError(array $stage): ?string
    {
        return filled($stage['stderr'] ?? null)
            ? (string) $stage['stderr']
            : ($stage['message'] ?? null);
    }

    /**
     * Dispatch to the right grading engine for the question type: in-app SQLite
     * row-set comparison for sql, and the Piston stdout pipeline for cp/oop
     * (oop additionally sends the language's driver harness).
     *
     * @param  Collection<int, TestCase>  $testCases
     * @return array<string, mixed>
     */
    private function evaluateForType(
        Question $question,
        ?Language $language,
        ?int $languageId,
        string $sourceCode,
        Collection $testCases
    ): array {
        if ($question->question_type === QuestionsType::Sql) {
            return $this->evaluateSqlCases($question, $sourceCode, $testCases);
        }

        $driverCode = $question->question_type === QuestionsType::Oop
            ? $question->questionLanguages()->where('language_id', $languageId)->value('driver_code')
            : null;

        return $this->evaluateCases($question, $language, $sourceCode, $testCases, $driverCode);
    }

    /**
     * @param  Collection<int, TestCase>  $testCases
     * @return array<string, mixed>
     */
    private function evaluateCases(
        Question $question,
        Language $language,
        string $sourceCode,
        Collection $testCases,
        ?string $driverCode = null
    ): array {
        $status = SubmissionStatus::Accepted;
        $failedTestCaseId = null;
        $maxTimeMs = null;
        $maxMemoryKb = null;
        $stderr = null;
        $passedCount = 0;
        $caseResults = [];

        foreach ($testCases as $testCase) {
            $response = $this->pistonService->executeSource(
                $question,
                $language,
                $sourceCode,
                $testCase,
                $driverCode
            );
            $compile = $response['compile'] ?? null;
            $run = $response['run'] ?? [];
            $metrics = $run !== [] ? $run : ($compile ?? []);
            $timeMs = $this->timeMetric($metrics);
            $memoryKb = $this->memoryMetric($metrics);

            $maxTimeMs = $this->maxMetric($maxTimeMs, $timeMs);
            $maxMemoryKb = $this->maxMetric($maxMemoryKb, $memoryKb);

            if ($compile !== null && $this->stageFailed($compile)) {
                $status = SubmissionStatus::CompileError;
                $failedTestCaseId = (int) $testCase->id;
                $stderr = $this->stageError($compile);

                break;
            }

            $status = match (true) {
                ($run['status'] ?? null) === 'TO' => SubmissionStatus::Tle,
                $this->memoryLimitExceeded($question, $run) => SubmissionStatus::Mle,
                $this->stageFailed($run) => SubmissionStatus::RuntimeError,
                trim((string) ($run['stdout'] ?? '')) !== trim((string) $testCase->expected_output) => SubmissionStatus::WrongAnswer,
                default => SubmissionStatus::Accepted,
            };

            $caseStderr = filled($run['stderr'] ?? null)
                ? (string) $run['stderr']
                : null;

            $caseResults[] = [
                'sample_test_case_id' => (int) $testCase->id,
                'status' => $status,
                'input' => $testCase->input,
                'expected_output' => $testCase->expected_output,
                'actual_output' => (string) ($run['stdout'] ?? ''),
                'time_ms' => $timeMs,
                'memory_kb' => $memoryKb,
                'stderr' => $caseStderr,
            ];

            if ($status === SubmissionStatus::Accepted) {
                $passedCount++;

                if ($stderr === null && $caseStderr !== null) {
                    $stderr = $caseStderr;
                }

                continue;
            }

            $failedTestCaseId = (int) $testCase->id;

            if (in_array($status, [
                SubmissionStatus::RuntimeError,
                SubmissionStatus::Tle,
                SubmissionStatus::Mle,
            ], true)) {
                $stderr = $this->stageError($run);
            }

            break;
        }

        return [
            'status' => $status,
            'passed_count' => $passedCount,
            'total_count' => $testCases->count(),
            'time_ms' => $maxTimeMs,
            'memory_kb' => $maxMemoryKb,
            'stderr' => $stderr,
            'failed_test_case_id' => $failedTestCaseId,
            'test_cases' => $caseResults,
        ];
    }

    /**
     * Grade a SQL question: run the student's query against an in-memory SQLite
     * seeded with the question schema, and compare the result rows to each test
     * case's expected_result. Short-circuits on the first failing case, matching
     * the Piston engine's contract and result shape.
     *
     * @param  Collection<int, TestCase>  $testCases
     * @return array<string, mixed>
     */
    private function evaluateSqlCases(
        Question $question,
        string $sourceCode,
        Collection $testCases
    ): array {
        $status = SubmissionStatus::Accepted;
        $failedTestCaseId = null;
        $stderr = null;
        $passedCount = 0;
        $caseResults = [];

        foreach ($testCases as $testCase) {
            $expected = is_array($testCase->expected_result) ? $testCase->expected_result : [];

            try {
                $rows = $this->sqlExecutionService->run($question->schema_sql, $sourceCode);
                $caseStatus = $this->rowsMatch($rows, $expected, (bool) $question->is_ordered)
                    ? SubmissionStatus::Accepted
                    : SubmissionStatus::WrongAnswer;
                $actualOutput = (string) json_encode($rows);
                $caseStderr = null;
            } catch (\Throwable $exception) {
                $caseStatus = SubmissionStatus::RuntimeError;
                $actualOutput = '';
                $caseStderr = $exception->getMessage();
            }

            $caseResults[] = [
                'sample_test_case_id' => (int) $testCase->id,
                'status' => $caseStatus,
                'input' => $testCase->input,
                'expected_output' => (string) json_encode($expected),
                'actual_output' => $actualOutput,
                'time_ms' => null,
                'memory_kb' => null,
                'stderr' => $caseStderr,
            ];

            if ($caseStatus === SubmissionStatus::Accepted) {
                $passedCount++;

                continue;
            }

            $status = $caseStatus;
            $failedTestCaseId = (int) $testCase->id;

            if ($caseStatus === SubmissionStatus::RuntimeError) {
                $stderr = $caseStderr;
            }

            break;
        }

        return [
            'status' => $status,
            'passed_count' => $passedCount,
            'total_count' => $testCases->count(),
            'time_ms' => null,
            'memory_kb' => null,
            'stderr' => $stderr,
            'failed_test_case_id' => $failedTestCaseId,
            'test_cases' => $caseResults,
        ];
    }

    /**
     * Compare student result rows to the expected row set. Unordered by default
     * (multiset comparison); exact-sequence when the question is ordered. Values
     * are stringified so 1 and "1" match across the JSON/SQLite boundary.
     *
     * @param  array<int, array<string, mixed>>  $actual
     * @param  array<int, array<string, mixed>>  $expected
     */
    private function rowsMatch(array $actual, array $expected, bool $ordered): bool
    {
        if (count($actual) !== count($expected)) {
            return false;
        }

        $actualRows = array_map([$this, 'normalizeRow'], $actual);
        $expectedRows = array_map([$this, 'normalizeRow'], $expected);

        if ($ordered) {
            return $actualRows === $expectedRows;
        }

        $actualSerialized = array_map('serialize', $actualRows);
        $expectedSerialized = array_map('serialize', $expectedRows);
        sort($actualSerialized);
        sort($expectedSerialized);

        return $actualSerialized === $expectedSerialized;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string|null>
     */
    private function normalizeRow(array $row): array
    {
        ksort($row);

        return array_map(
            fn ($value) => $value === null ? null : (string) $value,
            $row
        );
    }

    private function timeMetric(array $stage): ?int
    {
        $value = $stage['wall_time'] ?? $stage['cpu_time'] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    private function memoryMetric(array $stage): ?int
    {
        $value = $stage['memory'] ?? null;

        return is_numeric($value) ? (int) ceil(((int) $value) / 1024) : null;
    }

    private function maxMetric(?int $current, ?int $candidate): ?int
    {
        if ($candidate === null) {
            return $current;
        }

        return $current === null ? $candidate : max($current, $candidate);
    }
}
