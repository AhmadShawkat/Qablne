<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateQuestionRequest;
use App\Http\Requests\ListOwnedQuestionsRequest;
use App\Http\Requests\ListQuestionsRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\OwnedQuestionSummaryResource;
use App\Http\Resources\QuestionDetailResource;
use App\Http\Resources\QuestionSummaryResource;
use App\Models\Question;
use App\Services\QuestionService;
use App\Services\QuestionSuggestionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly QuestionService $service,
        private readonly QuestionSuggestionService $suggestionService
    ) {}

    /**
     * GET /api/questions
     */
    public function index(ListQuestionsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Question::class);

        $questions = $this->service->getLibrary(
            $request->validated(),
            $request->user(),
            $this->perPage($request)
        );

        $questions->through(
            fn (Question $question) => QuestionSummaryResource::make($question)
                ->resolve($request)
        );

        return $this->success(
            $questions,
            trans('messages.list_retrieved', ['model' => trans('models.question')])
        );
    }

    /**
     * GET /api/questions/suggestions
     *
     * "What to solve next" for the signed-in user: a global daily cp problem
     * plus up to 5 unsolved recommendations targeted at what they solve most.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Question::class);

        $userId = (int) $request->user()->getKey();
        $daily = $this->suggestionService->dailyFor($userId);
        $recommended = $this->suggestionService->recommendedFor($userId, $daily?->id);

        return $this->success(
            [
                'daily' => $daily
                    ? QuestionSummaryResource::make($daily)->resolve($request)
                    : null,
                'recommended' => $recommended
                    ->map(fn (Question $question) => QuestionSummaryResource::make($question)->resolve($request))
                    ->all(),
            ],
            trans('messages.suggestions_retrieved')
        );
    }

    /**
     * GET /api/questions/{id}
     */
    public function show(Question $question): JsonResponse
    {
        $this->authorize('view', $question);

        return $this->success(
            QuestionDetailResource::make($this->service->loadDetail($question))->resolve(request()),
            trans('messages.retrieved', ['model' => trans('models.question')])
        );
    }

    /**
     * POST /api/admin/questions
     */
    public function store(CreateQuestionRequest $request): JsonResponse
    {
        $this->authorize('create', Question::class);

        $data = $request->validated();
        // Record authorship so coaches can manage only their own questions
        // (admins become authors of what they create too, enabling "my questions").
        $data['created_by'] = (int) $request->user()->getKey();

        $question = $this->service->create($data);

        return $this->created(
            $question,
            trans('messages.created', ['model' => trans('models.question')])
        );
    }

    /**
     * GET /api/coach/questions — the authoring dashboard: every question the
     * caller created, across all visibilities.
     */
    public function mine(ListOwnedQuestionsRequest $request): JsonResponse
    {
        $this->authorize('create', Question::class);

        $questions = $this->service->getOwnedByCoach(
            $request->user(),
            $request->validated(),
            $this->perPage($request)
        );

        $questions->through(
            fn (Question $question) => OwnedQuestionSummaryResource::make($question)
                ->resolve($request)
        );

        return $this->success(
            $questions,
            trans('messages.list_retrieved', ['model' => trans('models.question')])
        );
    }

    /**
     * PUT /api/admin/questions/{id}
     */
    public function update(UpdateQuestionRequest $request, Question $question): JsonResponse
    {
        $this->authorize('update', $question);

        $question = $this->service->update($question, $request->validated());

        return $this->success(
            $question,
            trans('messages.updated', ['model' => trans('models.question')])
        );
    }

    /**
     * DELETE /api/admin/questions/{id}
     */
    public function destroy(Question $question): JsonResponse
    {
        $this->authorize('delete', $question);

        $this->service->delete($question);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.question')])
        );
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
            ->visibleTo($user)
            ->with([
                'tags:id,name',
                'companies:id,name,logo_path',
            ])
            ->get();
        $questions->each(
            fn (Question $question) => $question->setAttribute('is_solved', true)
        );

        $data = $questions->map(
            fn (Question $question) => QuestionSummaryResource::make($question)
                ->resolve($request)
        );

        return $this->success(
            $data,
            trans('messages.list_retrieved', ['model' => trans('models.question')])
        );
    }
}
