<?php

namespace App\Http\Resources;

use App\Enums\SubmissionStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SampleRunResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'question_id' => (int) $this->resource['question_id'],
            'language_id' => $this->nullableInteger($this->resource['language_id']),
            'status' => $this->statusValue($this->resource['status']),
            'passed_count' => (int) $this->resource['passed_count'],
            'total_count' => (int) $this->resource['total_count'],
            'time_ms' => $this->nullableInteger($this->resource['time_ms']),
            'memory_kb' => $this->nullableInteger($this->resource['memory_kb']),
            'stderr' => $this->resource['stderr'],
            'test_cases' => collect($this->resource['test_cases'])
                ->map(fn (array $testCase): array => [
                    'sample_test_case_id' => (int) $testCase['sample_test_case_id'],
                    'status' => $this->statusValue($testCase['status']),
                    'input' => $testCase['input'],
                    'expected_output' => $testCase['expected_output'],
                    'actual_output' => $testCase['actual_output'],
                    'time_ms' => $this->nullableInteger($testCase['time_ms']),
                    'memory_kb' => $this->nullableInteger($testCase['memory_kb']),
                    'stderr' => $testCase['stderr'],
                ])
                ->values()
                ->all(),
        ];
    }

    private function statusValue(SubmissionStatus|string $status): string
    {
        return $status instanceof SubmissionStatus ? $status->value : $status;
    }

    private function nullableInteger(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
