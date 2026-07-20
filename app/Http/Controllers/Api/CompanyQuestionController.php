<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateCompanyQuestionRequest;
use App\Http\Requests\UpdateCompanyQuestionRequest;
use App\Models\CompanyQuestion;
use App\Services\CompanyQuestionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyQuestionController extends Controller
{
    use HasPagination;

    public function __construct(
        protected CompanyQuestionService $service
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CompanyQuestion::class);
        $filters = $request->only(['company_id', 'question_id', 'search', 'sort_by', 'sort_dir']);
        $models = $this->service->getAll($filters, $this->perPage($request));
        return $this->success(
            $models,
            trans('messages.list_retrieved', ['model' => trans('models.company_question')])
        );
    }

    public function store(CreateCompanyQuestionRequest $request): JsonResponse
    {
        $this->authorize('create', CompanyQuestion::class);
        $model = $this->service->create($request->validated());
        return $this->created(
            $model,
            trans('messages.created', ['model' => trans('models.company_question')])
        );
    }

    public function show(CompanyQuestion $companyQuestion): JsonResponse
    {
        $this->authorize('view', $companyQuestion);
        return $this->success(
            $companyQuestion,
            trans('messages.retrieved', ['model' => trans('models.company_question')])
        );
    }

    public function update(UpdateCompanyQuestionRequest $request, CompanyQuestion $companyQuestion): JsonResponse
    {
        $this->authorize('update', $companyQuestion);
        $model = $this->service->update($companyQuestion, $request->validated());
        return $this->success(
            $model,
            trans('messages.updated', ['model' => trans('models.company_question')])
        );
    }

    public function destroy(CompanyQuestion $companyQuestion): JsonResponse
    {
        $this->authorize('delete', $companyQuestion);
        $this->service->delete($companyQuestion);
        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.company_question')])
        );
    }
}
