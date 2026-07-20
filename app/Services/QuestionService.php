<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Database\Eloquent\Model;
class QuestionService extends BaseService
{
    protected string $model = Question::class;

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
