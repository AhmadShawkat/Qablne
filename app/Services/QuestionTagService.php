<?php

namespace App\Services;

use App\Models\QuestionTag;

class QuestionTagService extends BaseService
{
    protected string $model = QuestionTag::class;

    // BaseService already provides getAll, find, create, update, delete
    // No custom logic required for this pivot
}
