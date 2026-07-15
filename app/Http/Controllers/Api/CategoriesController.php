<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use App\Traits\HasPagination;
use Illuminate\Http\Request;

class CategoriesController extends Controller
{
    use HasPagination;

    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Category::class);

        try {
            $categories = $this->categoryService->getAll(
                $request->only(['search', 'name', 'sort_by', 'sort_dir']),
                $this->perPage($request)
            );

            return $this->success($categories, trans('messages.list_retrieved', ['model' => trans('models.category')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage(), 500);
        }
    }

    public function create()
    {
        $this->authorize('create', Category::class);

        return $this->success(null, trans('messages.creation_form', ['model' => trans('models.category')]));
    }

    public function store(CreateCategoryRequest $request)
    {
        $this->authorize('create', Category::class);

        try {
            $category = $this->categoryService->create($request->validated());
            return $this->created($category, trans('messages.created', ['model' => trans('models.category')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function show(Category $category)
    {
        $this->authorize('view', $category);

        return $this->success($category, trans('messages.retrieved', ['model' => trans('models.category')]));
    }

    public function edit(Category $category)
    {
        $this->authorize('update', $category);

        return $this->success($category, trans('messages.retrieved', ['model' => trans('models.category')]));
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $this->authorize('update', $category);

        try {
            $category = $this->categoryService->update($category, $request->validated());
            return $this->success($category, trans('messages.updated', ['model' => trans('models.category')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);

        try {
            $this->categoryService->delete($category);
            return $this->success(null, trans('messages.deleted', ['model' => trans('models.category')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }
}
