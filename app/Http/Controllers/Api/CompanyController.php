<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateCompanyRequest;
use App\Http\Requests\ListCompaniesRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanySummaryResource;
use App\Models\Company;
use App\Services\CompanyService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class CompanyController extends Controller
{
    use HasPagination;

    protected CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    public function index(ListCompaniesRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Company::class);

        $companies = $this->companyService->getAll(
            $request->validated(),
            $this->perPage($request)
        );

        $companies->through(
            fn (Company $company) => CompanySummaryResource::make($company)
                ->resolve($request)
        );

        return $this->success(
            $companies,
            trans('messages.list_retrieved', ['model' => trans('models.company')])
        );
    }

    public function create()
    {
        $this->authorize('create', Company::class);

        return $this->success(null, trans('messages.creation_form', ['model' => trans('models.company')]));
    }

    public function store(CreateCompanyRequest $request)
    {
        $this->authorize('create', Company::class);

        try {
            $company = $this->companyService->create($request->validated());
            return $this->created($company, trans('messages.created', ['model' => trans('models.company')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function show(Company $company)
    {
        $this->authorize('view', $company);

        return $this->success($company, trans('messages.retrieved', ['model' => trans('models.company')]));
    }

    public function edit(Company $company)
    {
        $this->authorize('update', $company);

        return $this->success($company, trans('messages.retrieved', ['model' => trans('models.company')]));
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        $this->authorize('update', $company);

        try {
            $company = $this->companyService->update($company, $request->validated());
            return $this->success($company, trans('messages.updated', ['model' => trans('models.company')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function destroy(Company $company)
    {
        $this->authorize('delete', $company);

        try {
            $this->companyService->delete($company);
            return $this->success(null, trans('messages.deleted', ['model' => trans('models.company')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }
}
