<?php

namespace App\Services;

use App\Enums\QuestionsType;
use App\Models\Question;
use App\Models\QuestionLanguage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class QuestionService extends BaseService
{
    protected string $model = Question::class;

    public function __construct(
        private readonly LanguageService $languageService,
        private readonly SqlExecutionService $sqlExecutionService
    ) {
        parent::__construct();
    }

    /**
     * Load the relations the detail resource needs and, for SQL questions,
     * attach a structured schema preview (tables + columns + capped sample
     * rows) derived on the fly from schema_sql. A malformed schema is caught so
     * the detail endpoint never 500s on it — the preview is simply empty.
     */
    public function loadDetail(Question $question): Question
    {
        $question->load([
            'creator:id,name',
            'tags',
            'companies',
            'questionLanguages.language',
            'testCases' => fn ($query) => $query->where('is_sample', true),
        ]);

        if ($question->question_type === QuestionsType::Sql) {
            try {
                $tables = $this->sqlExecutionService->describeSchema(
                    $question->schema_sql,
                    (int) config('questions.schema_preview_rows', 10)
                );
            } catch (\Throwable) {
                $tables = [];
            }

            $question->setAttribute('schema_preview', $tables);
        }

        return $question;
    }

    public function getLibrary(
        array $filters,
        User $user,
        int $perPage = 15
    ): LengthAwarePaginator {
        $userId = $user->id;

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
            // Public questions plus the caller's own (admins see all). Filtered
            // in SQL so pagination meta stays accurate.
            ->visibleTo($user)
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

    /**
     * The coach dashboard: every question the coach authored, across all
     * visibilities, with the same filters and per-user solved flag as the
     * public library.
     */
    public function getOwnedByCoach(
        User $coach,
        array $filters,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->query()
            ->select([
                'id',
                'title',
                'question_type',
                'difficulty',
                'visibility',
                'time_limit_ms',
                'memory_limit_mb',
                'created_at',
            ])
            ->where('created_by', $coach->id)
            ->with([
                'tags:id,name',
                'companies:id,name,logo_path',
            ])
            ->withExists([
                'solvedBy as is_solved' => fn (Builder $query) => $query
                    ->where('user_id', $coach->id),
            ]);

        $query->filter([
            'search' => $filters['search'] ?? null,
            'difficulty' => $filters['difficulty'] ?? null,
            'question_type' => $filters['type'] ?? null,
        ]);

        if (filled($filters['visibility'] ?? null)) {
            $query->where('visibility', $filters['visibility']);
        }

        if (filled($filters['tag'] ?? null)) {
            $query->byTag((int) $filters['tag']);
        }

        if (filled($filters['company'] ?? null)) {
            $query->byCompany((int) $filters['company']);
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
