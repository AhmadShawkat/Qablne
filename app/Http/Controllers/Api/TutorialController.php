<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTutorialRequest;
use App\Http\Requests\UpdateTutorialRequest;
use App\Http\Resources\TutorialResource;
use App\Models\Question;
use App\Models\Tutorial;
use App\Services\TutorialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    public function __construct(
        private readonly TutorialService $service
    ) {}

    /**
     * GET /api/questions/{question}/tutorial — any user who may view the
     * question may read its tutorial (so private problems don't leak).
     */
    public function show(Request $request, Question $question): JsonResponse
    {
        $this->authorize('view', $question);

        $tutorial = $question->tutorial()->with('creator:id,name')->first();

        if (! $tutorial) {
            return $this->notFound(trans('tutorials.not_found'));
        }

        return $this->success(
            TutorialResource::make($tutorial)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.tutorial')])
        );
    }

    /**
     * POST /api/questions/{question}/tutorial — create or replace the question's
     * single tutorial. Admins on any question; coaches only on their own.
     */
    public function store(StoreTutorialRequest $request, Question $question): JsonResponse
    {
        $this->authorize('create', [Tutorial::class, $question]);

        $tutorial = $this->service->upsertForQuestion($question, $request->validated(), $request->user());
        $payload = TutorialResource::make($tutorial)->resolve($request);
        $message = trans(
            $tutorial->wasRecentlyCreated ? 'messages.created' : 'messages.updated',
            ['model' => trans('models.tutorial')]
        );

        return $tutorial->wasRecentlyCreated
            ? $this->created($payload, $message)
            : $this->success($payload, $message);
    }

    /**
     * PUT /api/questions/{question}/tutorial
     */
    public function update(UpdateTutorialRequest $request, Question $question): JsonResponse
    {
        $tutorial = $question->tutorial;

        if (! $tutorial) {
            return $this->notFound(trans('tutorials.not_found'));
        }

        $this->authorize('update', $tutorial);

        $tutorial = $this->service->updateTutorial($tutorial, $request->validated());

        return $this->success(
            TutorialResource::make($tutorial)->resolve($request),
            trans('messages.updated', ['model' => trans('models.tutorial')])
        );
    }

    /**
     * DELETE /api/questions/{question}/tutorial
     */
    public function destroy(Question $question): JsonResponse
    {
        $tutorial = $question->tutorial;

        if (! $tutorial) {
            return $this->notFound(trans('tutorials.not_found'));
        }

        $this->authorize('delete', $tutorial);
        $this->service->delete($tutorial);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.tutorial')])
        );
    }
}
