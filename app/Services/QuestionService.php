<?php

namespace App\Services;

use App\Enums\QuestionsType;
use App\Models\Question;
use App\Models\QuestionLanguage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class QuestionService extends BaseService
{
    protected string $model = Question::class;

    public function __construct(
        private readonly LanguageService $languageService
    ) {
        parent::__construct();
    }

    public function getLibrary(
        array $filters,
        int $userId,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->query()
            ->select([
                'id',
                'title',
                'question_type',
                'difficulty',
                'time_limit_ms',
                'memory_limit_mb',
                'created_at',
            ])
            ->with([
                'tags:id,name',
                'companies:id,name,logo_path',
            ])
            ->withExists([
                'solvedBy as is_solved' => fn (Builder $query) => $query
                    ->where('user_id', $userId),
            ]);

        $query->filter([
            'search' => $filters['search'] ?? null,
            'difficulty' => $filters['difficulty'] ?? null,
            'question_type' => $filters['type'] ?? null,
        ]);

        if (filled($filters['tag'] ?? null)) {
            $query->byTag((int) $filters['tag']);
        }

        if (filled($filters['company'] ?? null)) {
            $query->byCompany((int) $filters['company']);
        }

        // Solved/unsolved is filtered in SQL (not on the page) so pagination
        // meta stays accurate. Scoped to the authenticated user's solved rows.
        if (array_key_exists('solved', $filters) && $filters['solved'] !== null) {
            $solved = filter_var($filters['solved'], FILTER_VALIDATE_BOOLEAN);
            $relation = $solved ? 'whereHas' : 'whereDoesntHave';
            $query->{$relation}(
                'solvedBy',
                fn (Builder $q) => $q->where('user_id', $userId)
            );
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    private function syncQuestionLanguages(Question $question, ?array $languages): void
    {
        if ($languages === null) {
            return;
        }

        $incomingIds = collect($languages)->pluck('language_id')->all();

        if ($incomingIds === []) {
            $question->questionLanguages()->delete();

            return;
        }

        $question->questionLanguages()
            ->whereNotIn('language_id', $incomingIds)
            ->delete();

        $rows = collect($languages)->map(fn (array $lang) => [
            'question_id' => $question->id,
            'language_id' => $lang['language_id'],
            'driver_code' => $lang['driver_code'] ?? null,
            'starter_code' => $lang['starter_code'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        // update if exist
        QuestionLanguage::upsert(
            $rows,
            uniqueBy: ['question_id', 'language_id'],
            update: ['driver_code', 'starter_code', 'updated_at']
        );
    }

    public function create(array $data): Model
    {
        $tags = $data['tags'] ?? null;
        $companies = $data['companies'] ?? null;
        $languages = $this->resolveQuestionLanguages(
            $data['allowed_languages'] ?? null,
            $data['language_driver_codes'] ?? [],
            $data['languages'] ?? null
        );
        unset(
            $data['tags'],
            $data['companies'],
            $data['languages'],
            $data['allowed_languages'],
            $data['language_driver_codes']
        );

        $question = parent::create($data);

        if ($tags !== null) {
            $question->tags()->sync($tags);
        }
        if ($companies !== null) {
            $question->companies()->sync($companies);
        }
        $this->syncQuestionLanguages($question, $languages);

        return $question->refresh();
    }

    public function update(Model $model, array $data): Model
    {
        $tags = $data['tags'] ?? null;
        $companies = $data['companies'] ?? null;
        $languages = $this->resolveQuestionLanguages(
            $data['allowed_languages'] ?? null,
            $data['language_driver_codes'] ?? [],
            $data['languages'] ?? null
        );
        $currentType = $model->question_type instanceof QuestionsType
            ? $model->question_type->value
            : $model->question_type;
        $targetType = $data['question_type'] ?? $currentType;

        if ($targetType === 'sql') {
            $languages = [];
        }

        if ($targetType !== 'sql') {
            $data['schema_sql'] = null;
        }

        if ($targetType !== 'cp') {
            $data['input_format'] = null;
            $data['output_format'] = null;
        }
        unset(
            $data['tags'],
            $data['companies'],
            $data['languages'],
            $data['allowed_languages'],
            $data['language_driver_codes']
        );

        $question = parent::update($model, $data);

        if ($tags !== null) {
            $question->tags()->sync($tags);
        }
        if ($companies !== null) {
            $question->companies()->sync($companies);
        }
        if ($targetType === 'cp' && $languages === null) {
            $question->questionLanguages()->update(['driver_code' => null]);
        }

        $this->syncQuestionLanguages($question, $languages);

        return $question;
    }

    /**
     * @param  array<int, string>|null  $allowedLanguages
     * @param  array<string, string>  $driverCodes
     * @param  array<int, array<string, mixed>>|null  $legacyLanguages
     * @return array<int, array<string, mixed>>|null
     */
    private function resolveQuestionLanguages(
        ?array $allowedLanguages,
        array $driverCodes,
        ?array $legacyLanguages
    ): ?array {
        if ($allowedLanguages === null) {
            return $legacyLanguages;
        }

        return $this->languageService
            ->resolveLatestActive($allowedLanguages)
            ->map(fn ($language) => [
                'language_id' => $language->id,
                'driver_code' => $driverCodes[$language->piston_language] ?? null,
            ])
            ->all();
    }
}
