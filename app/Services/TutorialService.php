<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Tutorial;
use App\Models\User;

class TutorialService extends BaseService
{
    protected string $model = Tutorial::class;

    /**
     * Create or replace the (single) tutorial for a question. The unique
     * question_id constraint guarantees 1:1, so updateOrCreate keeps it stable.
     */
    public function upsertForQuestion(Question $question, array $data, User $author): Tutorial
    {
        $tutorial = Tutorial::updateOrCreate(
            ['question_id' => $question->id],
            [
                'body' => $data['body'],
                'video_urls' => $data['video_urls'] ?? null,
                'created_by' => $author->id,
            ]
        );

        return $tutorial->load('creator:id,name');
    }

    public function updateTutorial(Tutorial $tutorial, array $data): Tutorial
    {
        $tutorial->fill($data)->save();

        return $tutorial->load('creator:id,name');
    }
}
