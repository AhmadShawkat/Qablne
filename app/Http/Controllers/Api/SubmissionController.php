<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateSubmissionRequest;
use App\Models\Question;
use App\Models\Submission;
use App\Services\SubmissionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class SubmissionController extends Controller
{
    use HasPagination;

    public function __construct(
        protected SubmissionService $service
    ) {
    }

    public function index(Question $question): JsonResponse
    {
        $user = request()->user();
        $this->authorize('viewAnyForQuestion', [Submission::class, $question]);

        $submissions = $question->submissions()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($this->perPage(request()));

        return $this->success(
            $submissions,
            trans('messages.list_retrieved', ['model' => trans('models.submission')])
        );
    }

    public function store(CreateSubmissionRequest $request, Question $question): JsonResponse
    {
        $this->authorize('create', Submission::class);

        $submission = $this->service->create(array_merge(
            $request->validated(),
            ['question_id' => $question->id]
        ));

        // TODO: Dispatch GradingJob after creation
        // GradingJob::dispatch($submission);

        return $this->created(
            $submission,
            trans('messages.created', ['model' => trans('models.submission')])
        );
    }

    public function show(Submission $submission): JsonResponse
    {
        $this->authorize('view', $submission);

        return $this->success(
            $submission,
            trans('messages.retrieved', ['model' => trans('models.submission')])
        );
    }
}
