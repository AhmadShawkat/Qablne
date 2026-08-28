<?php

namespace App\Services;

use App\Models\Submission;
use App\Models\TestCase;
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

        $timeLimitMs = (int) ($submission->question->time_limit_ms ?? 3000);
        $memoryLimitBytes = (int) ($submission->question->memory_limit_mb ?? 256) * 1024 * 1024;

        $response = Http::baseUrl((string) config('services.piston.base_url'))
            ->acceptJson()
            ->timeout(max(10, (int) ceil($timeLimitMs / 1000) + 5))
            ->post('/api/v2/execute', [
                'language' => $submission->language->piston_language,
                'version' => $submission->language->version,
                'files' => [[
                    'name' => $submission->language->source_file_name,
                    'content' => $submission->source_code,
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

        if ($response->failed()) {
            Log::error('Piston execution failed', [
                'submission_id' => $submission->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Piston execution failed.');
        }

        return $response->json();
    }
}
