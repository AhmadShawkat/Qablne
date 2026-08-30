<?php

namespace App\Services;

use App\Enums\QuestionsType;
use App\Enums\SubmissionStatus;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\TestCase;
use App\Models\UserSolvedQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubmissionService extends BaseService
{
    protected string $model = Submission::class;

    public function __construct(
        private readonly PistonService $pistonService
    ) {
        parent::__construct();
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

        if ($submission->question->question_type !== QuestionsType::Cp) {
            throw new RuntimeException('Only CP submissions can be graded.');
        }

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

        $result = $this->evaluateCases(
            $submission->question,
            $submission->language,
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
    public function runSamples(Question $question, int $languageId, string $sourceCode): array
    {
        if ($question->question_type !== QuestionsType::Cp) {
            throw new RuntimeException('Only CP sample runs are supported.');
        }

        $questionLanguage = $question->questionLanguages()
            ->with('language')
            ->where('language_id', $languageId)
            ->firstOrFail();

        $testCases = $question->testCases()
            ->sample()
            ->orderBy('id')
            ->get();

        if ($testCases->isEmpty()) {
            throw new RuntimeException('Question has no sample test cases configured.');
        }

        return array_merge([
            'question_id' => (int) $question->id,
            'language_id' => (int) $questionLanguage->language->id,
        ], $this->evaluateCases(
            $question,
            $questionLanguage->language,
            $sourceCode,
            $testCases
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
     * @param  Collection<int, TestCase>  $testCases
     * @return array<string, mixed>
     */
    private function evaluateCases(
        Question $question,
        Language $language,
        string $sourceCode,
        Collection $testCases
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
                $testCase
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
