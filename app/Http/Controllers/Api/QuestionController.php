<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Models\Question;
use App\Services\QuestionService;

use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly QuestionService $service
    ) {}

    /**
     * GET /api/questions
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Question::class);

        $filters = $request->only([
            'tag', 'difficulty', 'company', 'type',
            'search', 'sort_by', 'sort_dir',
        ]);

        $questions = $this->service->getAll($filters, $this->perPage($request));

        return $this->success($questions);
    }

    /**
     * GET /api/questions/{id}
     */
    public function show(Question $question): JsonResponse
    {
        $this->authorize('view', $question);

        $question->load([
            'tags',
            'companies',
        ]);

        //TODO
        // Sample test cases are loaded only if the relationship exists
        if (method_exists($question, 'testCases')) {
            $question->load(['testCases' => fn ($q) => $q->where('is_sample', true)]);
        }

        return $this->success($question);
    }

    /**
     * POST /api/admin/questions
     */
    public function store(CreateQuestionRequest $request): JsonResponse
    {
        $this->authorize('create', Question::class);

        $question = $this->service->create($request->validated());

        return $this->created($question);
    }

    /**
     * PUT /api/admin/questions/{id}
     */
    public function update(UpdateQuestionRequest $request, Question $question): JsonResponse
    {
        $this->authorize('update', $question);

        $question = $this->service->update($question, $request->validated());

        return $this->success($question);
    }

    /**
     * DELETE /api/admin/questions/{id}
     */
    public function destroy(Question $question): JsonResponse
    {
        $this->authorize('delete', $question);

        $this->service->delete($question);

        return $this->noContent();
    }

    /**
     * GET /api/questions/solved
     */
    public function solved(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Question::class);

        $user = $request->user();

        $solvedIds = $user->solvedQuestions()->pluck('question_id');

        $questions = Question::whereIn('id', $solvedIds)
            ->with('tags')
            ->get();

        return $this->success($questions);
    }
}
