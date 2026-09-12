<?php

namespace App\Http\Resources;

use App\Enums\QuestionsType;
use App\Enums\SubmissionStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GlobalSubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canViewSource = (bool) $this->can_view_source;

        return [
            'id' => (int) $this->id,
            'question' => [
                'id' => (int) $this->question_id,
                'title' => $this->question?->title,
                'type' => $this->question?->question_type instanceof QuestionsType
                    ? $this->question->question_type->value
                    : (string) $this->question?->question_type,
            ],
            'user' => [
                'id' => (int) $this->user_id,
                'name' => $this->user?->name,
            ],
            'language' => $this->language_id === null ? null : [
                'id' => (int) $this->language_id,
                'label' => $this->language?->display_name,
                'value' => $this->language?->piston_language,
            ],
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
