<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTagRequest;
use App\Http\Requests\ListTagsRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Http\Resources\TagSummaryResource;
use App\Models\Tag;
use App\Services\TagService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class TagController extends Controller
{
    use HasPagination;

    protected TagService $tagService;

    public function __construct(TagService $tagService)
    {
        $this->tagService = $tagService;
    }

    public function index(ListTagsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Tag::class);

        $tags = $this->tagService->getAll(
            $request->validated(),
            $this->perPage($request)
        );

        $tags->through(
            fn (Tag $tag) => TagSummaryResource::make($tag)
                ->resolve($request)
        );

        return $this->success(
            $tags,
            trans('messages.list_retrieved', ['model' => trans('models.tag')])
        );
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
