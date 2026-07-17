<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use App\Services\TagService;
use App\Traits\HasPagination;
use Illuminate\Http\Request;

class TagsController extends Controller
{
    use HasPagination;

    protected TagService $tagService;

    public function __construct(TagService $tagService)
    {
        $this->tagService = $tagService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Tag::class);

        try {
            $tags = $this->tagService->getAll(
                $request->only(['search', 'name', 'sort_by', 'sort_dir']),
                $this->perPage($request)
            );

            return $this->success($tags, trans('messages.list_retrieved', ['model' => trans('models.tag')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage(), 500);
        }
    }

    public function create()
    {
        $this->authorize('create', Tag::class);

        return $this->success(null, trans('messages.creation_form', ['model' => trans('models.tag')]));
    }

    public function store(CreateTagRequest $request)
    {
        $this->authorize('create', Tag::class);

        try {
            $tag = $this->tagService->create($request->validated());
            return $this->created($tag, trans('messages.created', ['model' => trans('models.tag')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function show(Tag $tag)
    {
        $this->authorize('view', $tag);

        return $this->success($tag, trans('messages.retrieved', ['model' => trans('models.tag')]));
    }

    public function edit(Tag $tag)
    {
        $this->authorize('update', $tag);

        return $this->success($tag, trans('messages.retrieved', ['model' => trans('models.tag')]));
    }

    public function update(UpdateTagRequest $request, Tag $tag)
    {

        $this->authorize('update', $tag);

        try {
            $tag = $this->tagService->update($tag, $request->validated());
            return $this->success($tag, trans('messages.updated', ['model' => trans('models.tag')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function destroy(Tag $tag)
    {
        $this->authorize('delete', $tag);

        try {
            $this->tagService->delete($tag);
            return $this->success(null, trans('messages.deleted', ['model' => trans('models.tag')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }
}
