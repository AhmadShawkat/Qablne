<?php

namespace App\Http\Resources;

use App\Enums\SubmissionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A submission row in the public per-question list. Everyone sees the verdict
 * metadata and the submitter's identity; the source code and stderr are only
 * included when `can_view_source` is set on the model (own row, admin, question
 * author, or a viewer who has solved the question). The controller stamps that
 * flag per row.
 */
class SubmissionListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canViewSource = (bool) $this->can_view_source;

        return [
            'id' => (int) $this->id,
            'question_id' => (int) $this->question_id,
            'user' => [
                'id' => (int) $this->user_id,
                'name' => $this->user?->name,
            ],
            'language_id' => $this->language_id === null ? null : (int) $this->language_id,
            'status' => $this->status instanceof SubmissionStatus
                ? $this->status->value
                : (string) $this->status,
            'time_ms' => $this->time_ms === null ? null : (int) $this->time_ms,
            'memory_kb' => $this->memory_kb === null ? null : (int) $this->memory_kb,
            'can_view_source' => $canViewSource,
            'source_code' => $this->when($canViewSource, fn () => (string) $this->source_code),
            'stderr' => $this->when($canViewSource, fn () => $this->stderr),
            'created_at' => CarbonImmutable::parse($this->created_at)
                ->utc()
                ->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
