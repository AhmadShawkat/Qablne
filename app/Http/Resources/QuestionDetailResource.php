<?php

namespace App\Http\Resources;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Enums\QuestionVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionDetailResource extends JsonResource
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
            'statement' => (string) $this->statement,
            'constraints' => $this->constraints,
            'input_format' => $this->input_format,
            'output_format' => $this->output_format,
            'schema_sql' => $this->schema_sql,
            // Structured schema for SQL questions (tables, columns/types and a
            // capped preview of the seeded rows); null for cp/oop. Built in
            // QuestionService::loadDetail. Prefer this over parsing schema_sql.
            'schema' => $this->schemaPreview(),
            'difficulty' => $this->difficulty instanceof QuestionsDifficulty
                ? $this->difficulty->value
                : (string) $this->difficulty,
            'visibility' => $this->visibility instanceof QuestionVisibility
                ? $this->visibility->value
                : (string) $this->visibility,
            'source_url' => $this->source_url,
            'author' => [
                'id' => $this->created_by === null ? null : (int) $this->created_by,
                'name' => $this->creator?->name,
            ],
            'time_limit_ms' => $this->time_limit_ms === null ? null : (int) $this->time_limit_ms,
            'memory_limit_mb' => $this->memory_limit_mb === null ? null : (int) $this->memory_limit_mb,
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => (int) $tag->id,
                'name' => (string) $tag->name,
            ])->values()->all(), []),
            'companies' => $this->whenLoaded('companies', fn () => $this->companies->map(fn ($company) => [
                'id' => (int) $company->id,
                'name' => (string) $company->name,
                'logo_path' => $company->logo_path,
            ])->values()->all(), []),
            'languages' => $this->whenLoaded('questionLanguages', fn () => $this->questionLanguages
                ->map(fn ($questionLanguage) => [
                    'id' => (int) $questionLanguage->language->id,
                    'piston_language' => (string) $questionLanguage->language->piston_language,
                    'display_name' => (string) $questionLanguage->language->display_name,
                    'version' => (string) $questionLanguage->language->version,
                    'source_file_name' => (string) $questionLanguage->language->source_file_name,
                    'starter_code' => $questionLanguage->starter_code,
                ])->values()->all(), []),
            'allowed_languages' => $this->whenLoaded(
                'questionLanguages',
                fn () => $this->questionLanguages
                    ->pluck('language.piston_language')
                    ->values()
                    ->all(),
                []
            ),
            'sample_test_cases' => $this->whenLoaded('testCases', fn () => $this->testCases->map(fn ($testCase) => [
                'id' => (int) $testCase->id,
                'input' => $testCase->input,
                'expected_output' => $testCase->expected_output,
                'expected_result' => $testCase->expected_result,
            ])->values()->all(), []),
        ];
    }

    /**
     * @return array{tables: array<int, array<string, mixed>>}|null
     */
    private function schemaPreview(): ?array
    {
        $type = $this->question_type instanceof QuestionsType
            ? $this->question_type
            : QuestionsType::tryFrom((string) $this->question_type);

        if ($type !== QuestionsType::Sql) {
            return null;
        }

        return ['tables' => $this->schema_preview ?? []];
    }
}
