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
        TestCase $testCase
    ): array {
        $timeLimitMs = (int) ($question->time_limit_ms ?? 3000);
        $memoryLimitBytes = (int) ($question->memory_limit_mb ?? 256) * 1024 * 1024;

        try {
            $response = Http::baseUrl((string) config('services.piston.base_url'))
                ->acceptJson()
                ->timeout(max(10, (int) ceil($timeLimitMs / 1000) + 5))
                ->post('/api/v2/execute', [
                    'language' => $language->piston_language,
                    'version' => $language->version,
                    'files' => [[
                        'name' => $language->source_file_name,
                        'content' => $sourceCode,
                        'encoding' => 'utf8',
                    ]],
                    'stdin' => $testCase->input ?? '',
                    'args' => [],
                    'run_timeout' => $timeLimitMs,
                    'compile_timeout' => $timeLimitMs,
                    'run_cpu_time' => $timeLimitMs,
                    'compile_cpu_time' => $timeLimitMs,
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
}
