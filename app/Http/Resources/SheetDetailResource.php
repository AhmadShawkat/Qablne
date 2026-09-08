<?php

namespace App\Http\Resources;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Enums\QuestionVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SheetDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'description' => $this->description,
            'visibility' => $this->visibility instanceof QuestionVisibility
                ? $this->visibility->value
                : (string) $this->visibility,
            'group_id' => $this->group_id === null ? null : (int) $this->group_id,
            'creator' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
            'problems' => $this->whenLoaded('questions', fn () => $this->questions
                ->map(fn ($question) => [
                    'position' => (int) $question->pivot->position,
                    'question' => [
                        'id' => (int) $question->id,
                        'title' => (string) $question->title,
                        'difficulty' => $question->difficulty instanceof QuestionsDifficulty
                            ? $question->difficulty->value
                            : (string) $question->difficulty,
                        'question_type' => $question->question_type instanceof QuestionsType
                            ? $question->question_type->value
                            : (string) $question->question_type,
                    ],
                    'is_solved' => (bool) $question->is_solved,
                ])
                ->values()
                ->all(), []),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
