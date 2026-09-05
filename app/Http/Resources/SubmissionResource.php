<?php

namespace App\Http\Resources;

use App\Enums\SubmissionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'question_id' => (int) $this->question_id,
            'language_id' => $this->language_id === null ? null : (int) $this->language_id,
            'source_code' => (string) $this->source_code,
            'status' => $this->status instanceof SubmissionStatus
                ? $this->status->value
                : (string) $this->status,
            'time_ms' => $this->time_ms === null ? null : (int) $this->time_ms,
            'memory_kb' => $this->memory_kb === null ? null : (int) $this->memory_kb,
            'stderr' => $this->stderr,
            'created_at' => CarbonImmutable::parse($this->created_at)
                ->utc()
                ->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
