<?php

namespace App\Http\Resources;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Enums\QuestionVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Question card for the coach authoring dashboard. Same shape as
 * QuestionSummaryResource plus `visibility`, since the author needs to see
 * which of their problems are public vs private.
 */
class OwnedQuestionSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'question_type' => $this->question_type instanceof QuestionsType
                ? $this->question_type->value
                : (string) $this->question_type,
            'difficulty' => $this->difficulty instanceof QuestionsDifficulty
                ? $this->difficulty->value
                : (string) $this->difficulty,
            'visibility' => $this->visibility instanceof QuestionVisibility
                ? $this->visibility->value
                : (string) $this->visibility,
            'time_limit_ms' => $this->time_limit_ms === null
                ? null
                : (int) $this->time_limit_ms,
            'memory_limit_mb' => $this->memory_limit_mb === null
                ? null
                : (int) $this->memory_limit_mb,
            'tags' => $this->whenLoaded(
                'tags',
                fn () => $this->tags
                    ->map(fn ($tag) => [
                        'id' => (int) $tag->id,
                        'name' => (string) $tag->name,
                    ])
                    ->values()
                    ->all(),
                []
            ),
            'companies' => $this->whenLoaded(
                'companies',
                fn () => $this->companies
                    ->map(fn ($company) => [
                        'id' => (int) $company->id,
                        'name' => (string) $company->name,
                        'logo_path' => $company->logo_path,
                    ])
                    ->values()
                    ->all(),
                []
            ),
            'is_solved' => (bool) $this->is_solved,
        ];
    }
}
