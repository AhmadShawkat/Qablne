<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTestCaseRequest;
use App\Http\Requests\ListTestCasesRequest;
use App\Http\Resources\AdminTestCaseResource;
use App\Models\Question;
use App\Models\TestCase;
use App\Services\TestCaseService;
use App\Traits\ApiResponse;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class TestCaseController extends Controller
{
    use ApiResponse, HasPagination;

    public function __construct(protected TestCaseService $testCaseService) {}

    /**
     * List every test case for an admin, including hidden grading cases.
     */
    public function index(ListTestCasesRequest $request, Question $question): JsonResponse
    {
        $this->authorize('viewAny', TestCase::class);

        $testCases = $this->testCaseService->getForQuestion(
            $question,
            $this->perPage($request)
        );

        $testCases->through(
            fn (TestCase $testCase) => AdminTestCaseResource::make($testCase)
                ->resolve($request)
        );

        return $this->success(
            $testCases,
            trans('messages.list_retrieved', ['model' => trans('models.test_case')])
        );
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
