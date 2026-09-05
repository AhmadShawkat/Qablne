<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PistonService
{
    private const DEFAULT_COMPILE_TIMEOUT_MS = 10_000;

    private const HTTP_TIMEOUT_OVERHEAD_SECONDS = 5;

    public function getLanguages(): array
    {
        $response = Http::baseUrl((string) config('services.piston.base_url'))
            ->acceptJson()
            ->get('/api/v2/runtimes');

        if ($response->failed()) {
            throw new RuntimeException('Failed to fetch languages from Piston API.');
        }

        return $response->json();
    }

    public function execute(Submission $submission, TestCase $testCase): array
    {
        $submission->loadMissing(['language', 'question']);

        return $this->executeSource(
            $submission->question,
            $submission->language,
            $submission->source_code,
            $testCase
        );
    }

    public function executeSource(
        Question $question,
        Language $language,
        string $sourceCode,
        TestCase $testCase,
        ?string $driverCode = null
    ): array {
        $timeLimitMs = (int) ($question->time_limit_ms ?? 3000);
        $compileTimeoutMs = $this->compileTimeoutMs();
        $memoryLimitBytes = (int) ($question->memory_limit_mb ?? 256) * 1024 * 1024;
        $httpTimeoutSeconds = (int) ceil(($compileTimeoutMs + $timeLimitMs) / 1000)
            + self::HTTP_TIMEOUT_OVERHEAD_SECONDS;

        try {
            $response = Http::baseUrl((string) config('services.piston.base_url'))
                ->acceptJson()
                ->timeout($httpTimeoutSeconds)
                ->post('/api/v2/execute', [
                    'language' => $language->piston_language,
                    'version' => $language->version,
                    'files' => $this->buildFiles($language, $sourceCode, $driverCode),
                    'stdin' => $testCase->input ?? '',
                    'args' => [],
                    'run_timeout' => $timeLimitMs,
                    'compile_timeout' => $compileTimeoutMs,
                    'run_cpu_time' => $timeLimitMs,
                    'compile_cpu_time' => $compileTimeoutMs,
                    'compile_memory_limit' => $memoryLimitBytes,
                    'run_memory_limit' => $memoryLimitBytes,
                ]);
        } catch (ConnectionException $exception) {
            Log::error('Piston execution request failed', [
                'question_id' => $question->id,
                'language_id' => $language->id,
                'exception' => $exception::class,
            ]);

            throw new RuntimeException('Piston execution failed.', previous: $exception);
        }

        if ($response->failed()) {
            Log::error('Piston execution failed', [
                'question_id' => $question->id,
                'language_id' => $language->id,
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Piston execution failed.');
        }

        return $response->json();
    }

    /**
     * Build Piston's files list. For OOP the admin-authored driver harness is
     * sent as the entrypoint (first file) and references the student's file by
     * its source_file_name; the student's code is the second file. For cp/sql
     * there is just the single student file.
     *
     * @return array<int, array<string, string>>
     */
    private function buildFiles(Language $language, string $sourceCode, ?string $driverCode): array
    {
        $studentFile = [
            'name' => $language->source_file_name,
            'content' => $sourceCode,
            'encoding' => 'utf8',
        ];

        if (! filled($driverCode)) {
            return [$studentFile];
        }

        $extension = pathinfo((string) $language->source_file_name, PATHINFO_EXTENSION);
        $driverName = $extension === '' ? 'driver' : 'driver.'.$extension;

        return [
            ['name' => $driverName, 'content' => $driverCode, 'encoding' => 'utf8'],
            $studentFile,
        ];
    }

    private function compileTimeoutMs(): int
    {
        $configuredTimeout = filter_var(
            config('services.piston.compile_timeout_ms'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $configuredTimeout === false
            ? self::DEFAULT_COMPILE_TIMEOUT_MS
            : $configuredTimeout;
    }
}
