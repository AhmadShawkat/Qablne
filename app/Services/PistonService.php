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
     * Build Piston's files list.
     *
     * For cp/sql there is just the single student file.
     *
     * For OOP the admin-authored driver harness is combined with the student's
     * code. How depends on the runtime:
     *  - Multi-file runtimes (e.g. Python): the driver is the entrypoint (first
     *    file) and references the student's file by its source_file_name; the
     *    student's code is a second file loaded at runtime.
     *  - Single-file runtimes (e.g. Java's `java Main.java` mode, which executes
     *    only the first file): the driver and student code are merged into one
     *    source file, with imports hoisted to the top and the driver's entry
     *    class (the one with `main`) placed first.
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

        if ($this->isSingleFileLanguage($language)) {
            return [[
                'name' => $language->source_file_name,
                'content' => $this->mergeDriverAndStudent($language, (string) $driverCode, $sourceCode),
                'encoding' => 'utf8',
            ]];
        }

        $extension = pathinfo((string) $language->source_file_name, PATHINFO_EXTENSION);
        $driverName = $extension === '' ? 'driver' : 'driver.'.$extension;

        return [
            ['name' => $driverName, 'content' => $driverCode, 'encoding' => 'utf8'],
            $studentFile,
        ];
    }

    private function isSingleFileLanguage(Language $language): bool
    {
        $languages = (array) config('services.piston.single_file_languages', []);

        return in_array($language->piston_language, $languages, true);
    }

    /**
     * Merge the driver harness and the student's source into one compilation
     * unit for single-file runtimes. Import/using directives from both sources
     * are de-duplicated and hoisted above every type declaration (required by
     * Java/C#), then the driver body (which carries the entry point) is emitted
     * before the student body.
     */
    private function mergeDriverAndStudent(Language $language, string $driverCode, string $studentCode): string
    {
        $imports = [];

        $stripImports = function (string $code) use (&$imports): string {
            $body = [];

            foreach (preg_split('/\R/', $code) as $line) {
                if (preg_match('/^\s*(import\s+[^;]+;|using\s+[^;]+;)\s*$/', $line)) {
                    $imports[trim($line)] = true; // de-dupe by exact directive
                } else {
                    $body[] = $line;
                }
            }

            return trim(implode("\n", $body));
        };

        $driverBody = $stripImports($driverCode);
        $studentBody = $stripImports($studentCode);

        $sections = [];

        if ($imports !== []) {
            $sections[] = implode("\n", array_keys($imports));
        }

        $sections[] = $driverBody;
        $sections[] = $studentBody;

        return implode("\n\n", array_filter($sections))."\n";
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
