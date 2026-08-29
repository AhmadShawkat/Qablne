<?php

namespace App\Services;

use App\Models\Question;
use App\Models\TestCase;
use Illuminate\Pagination\LengthAwarePaginator;

class TestCaseService extends BaseService
{
    protected string $model = TestCase::class;

    public function getForQuestion(Question $question, int $perPage = 15): LengthAwarePaginator
    {
        return $question->testCases()
            ->orderBy('id')
            ->paginate($perPage);
    }
}
