<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateUserSolvedQuestionRequest;
use App\Http\Requests\UpdateUserSolvedQuestionRequest;
use App\Models\UserSolvedQuestion;
use App\Services\UserSolvedQuestionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSolvedQuestionController extends Controller
{
    use HasPagination;

    public function __construct(
        protected UserSolvedQuestionService $service
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', UserSolvedQuestion::class);

        $filters = $request->only(['user_id', 'question_id', 'search', 'sort_by', 'sort_dir']);
        $items   = $this->service->getAll($filters, $this->perPage($request));

        return $this->success(
            $items,
            trans('messages.list_retrieved', ['model' => trans('models.user_solved_question')])
        );
    }

    public function show(UserSolvedQuestion $userSolvedQuestion): JsonResponse
    {
        $this->authorize('view', $userSolvedQuestion);

        return $this->success(
            $userSolvedQuestion,
            trans('messages.retrieved', ['model' => trans('models.user_solved_question')])
        );
    }

    public function store(CreateUserSolvedQuestionRequest $request): JsonResponse
    {
        $this->authorize('create', UserSolvedQuestion::class);

        $item = $this->service->create($request->validated());

        return $this->created(
            $item,
            trans('messages.created', ['model' => trans('models.user_solved_question')])
        );
    }

    public function update(
        UpdateUserSolvedQuestionRequest $request,
        UserSolvedQuestion $userSolvedQuestion
    ): JsonResponse {
        $this->authorize('update', $userSolvedQuestion);

        $item = $this->service->update($userSolvedQuestion, $request->validated());

        return $this->success(
            $item,
            trans('messages.updated', ['model' => trans('models.user_solved_question')])
        );
    }

    public function destroy(UserSolvedQuestion $userSolvedQuestion): JsonResponse
    {
        $this->authorize('delete', $userSolvedQuestion);

        $this->service->delete($userSolvedQuestion);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.user_solved_question')])
        );
    }
}
