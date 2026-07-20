<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTestCaseRequest;
use App\Models\TestCase;
use App\Models\Question;
use App\Services\TestCaseService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class TestCaseController extends Controller
{
    use ApiResponse;

    public function __construct(protected TestCaseService $testCaseService)
    {
    }

    /**
     * Store a newly created test case.
     */
    public function store(CreateTestCaseRequest $request, Question $question): JsonResponse
    {
        $this->authorize('create', TestCase::class);

        $data = $request->validated();
        $data['question_id'] = $question->id;

        $testCase = $this->testCaseService->create($data);

        return $this->created(
            $testCase,
            trans('messages.created', ['model' => trans('models.test_case')])
        );
    }

    /**
     * Remove the specified test case.
     */
    public function destroy(TestCase $testCase): JsonResponse
    {
        $this->authorize('delete', $testCase);

        $this->testCaseService->delete($testCase);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.test_case')])
        );
    }
}
