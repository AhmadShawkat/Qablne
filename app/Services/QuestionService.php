<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class QuestionService extends BaseService
{
    protected string $model = Question::class;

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

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $data): Model
    {
        $tags = $data['tags'] ?? null;
        $companies = $data['companies'] ?? null;
        unset($data['tags'], $data['companies']);

        $question = parent::create($data);

        if ($tags !== null) {
            $question->tags()->sync($tags);
        }
        if ($companies !== null) {
            $question->companies()->sync($companies);
        }

        return $question->refresh();
    }

    public function update(Model $model, array $data): Model
    {
        $tags = $data['tags'] ?? null;
        $companies = $data['companies'] ?? null;
        unset($data['tags'], $data['companies']);

        $question = parent::update($model, $data);

        if ($tags !== null) {
            $question->tags()->sync($tags);
        }
        if ($companies !== null) {
            $question->companies()->sync($companies);
        }

        return $question;
    }
}
