<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateQuestionTagRequest;
use App\Http\Requests\UpdateQuestionTagRequest;
use App\Models\QuestionTag;
use App\Services\QuestionTagService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionTagController extends Controller
{
    use HasPagination;

    public function __construct(
        protected QuestionTagService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', QuestionTag::class);
        $filters = $request->only(['sort_by', 'sort_dir', 'search']);
        $models = $this->service->getAll($filters, $this->perPage($request));
        return $this->success($models, trans('messages.list_retrieved', ['model' => trans('models.question_tag')]));
    }

    public function show(QuestionTag $questionTag): JsonResponse
    {
        $this->authorize('view', $questionTag);
        return $this->success($questionTag, trans('messages.retrieved', ['model' => trans('models.question_tag')]));
    }

    public function store(CreateQuestionTagRequest $request): JsonResponse
    {
        $this->authorize('create', QuestionTag::class);
        $model = $this->service->create($request->validated());
        return $this->success($model, trans('messages.created', ['model' => trans('models.question_tag')]), 201);
    }

    public function update(UpdateQuestionTagRequest $request, QuestionTag $questionTag): JsonResponse
    {
        $this->authorize('update', $questionTag);
        $model = $this->service->update($questionTag, $request->validated());
        return $this->success($model, trans('messages.updated', ['model' => trans('models.question_tag')]));
    }

    public function destroy(QuestionTag $questionTag): JsonResponse
    {
        $this->authorize('delete', $questionTag);
        $this->service->delete($questionTag);
        return $this->noContent(trans('messages.deleted', ['model' => trans('models.question_tag')]));
    }
}
