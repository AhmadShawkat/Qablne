<?php

namespace App\Services;

use App\Enums\QuestionsType;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\UserSolvedQuestion;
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

        $submission->loadMissing(['language', 'question.testCases']);

        if ($submission->question->question_type !== QuestionsType::Cp) {
            throw new RuntimeException('Only CP submissions can be graded.');
        }

        if ($submission->question->testCases->isEmpty()) {
            throw new RuntimeException('Question has no test cases configured.');
        }

        $submission->update([
            'status' => SubmissionStatus::Running,
            'failed_test_case_id' => null,
            'time_ms' => null,
            'memory_kb' => null,
            'stderr' => null,
        ]);

        $maxTimeMs = 0;
        $maxMemoryKb = 0;

        foreach ($submission->question->testCases as $testCase) {
            $response = $this->pistonService->execute($submission, $testCase);
            $compile = $response['compile'] ?? null;
            $run = $response['run'] ?? [];

            $metrics = $run !== [] ? $run : ($compile ?? []);
            $maxTimeMs = max($maxTimeMs, (int) ($metrics['wall_time'] ?? $metrics['cpu_time'] ?? 0));
            $maxMemoryKb = max($maxMemoryKb, (int) ceil(((int) ($metrics['memory'] ?? 0)) / 1024));

            if ($compile !== null && $this->stageFailed($compile)) {
                return $this->finish(
                    $submission,
                    SubmissionStatus::CompileError,
                    $testCase->id,
                    $maxTimeMs,
                    $maxMemoryKb,
                    $this->stageError($compile)
                );
            }

            if (($run['status'] ?? null) === 'TO') {
                return $this->finish(
                    $submission,
                    SubmissionStatus::Tle,
                    $testCase->id,
                    $maxTimeMs,
                    $maxMemoryKb,
                    $this->stageError($run)
                );
            }

            if ($this->memoryLimitExceeded($submission, $run)) {
                return $this->finish(
                    $submission,
                    SubmissionStatus::Mle,
                    $testCase->id,
                    $maxTimeMs,
                    $maxMemoryKb,
                    $this->stageError($run)
                );
            }

            if ($this->stageFailed($run)) {
                return $this->finish(
                    $submission,
                    SubmissionStatus::RuntimeError,
                    $testCase->id,
                    $maxTimeMs,
                    $maxMemoryKb,
                    $this->stageError($run)
                );
            }

            if (trim((string) ($run['stdout'] ?? '')) !== trim((string) $testCase->expected_output)) {
                return $this->finish(
                    $submission,
                    SubmissionStatus::WrongAnswer,
                    $testCase->id,
                    $maxTimeMs,
                    $maxMemoryKb
                );
            }
        }

        return DB::transaction(function () use ($submission, $maxTimeMs, $maxMemoryKb): Submission {
            $submission->update([
                'status' => SubmissionStatus::Accepted,
                'failed_test_case_id' => null,
                'time_ms' => $maxTimeMs,
                'memory_kb' => $maxMemoryKb,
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

    private function finish(
        Submission $submission,
        SubmissionStatus $status,
        int $failedTestCaseId,
        int $timeMs,
        int $memoryKb,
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

    private function memoryLimitExceeded(Submission $submission, array $run): bool
    {
        $message = strtolower((string) ($run['message'] ?? ''));
        $limitBytes = (int) ($submission->question->memory_limit_mb ?? 256) * 1024 * 1024;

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
}
