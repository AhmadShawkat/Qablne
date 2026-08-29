<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Jobs\GradingJob;
use App\Models\Question;
use App\Models\Submission;
use App\Services\SubmissionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;

class SubmissionController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly SubmissionService $service,
    ) {}

    public function index(Question $question): JsonResponse
    {
        $user = request()->user();
        $this->authorize('viewAnyForQuestion', [Submission::class, $question]);

        $submissions = $question->submissions()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage(request()));

        $submissions->through(
            fn (Submission $submission) => SubmissionResource::make($submission)
                ->resolve(request())
        );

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

        GradingJob::dispatch($submission);

        return $this->created(
            SubmissionResource::make($submission)->resolve($request),
            trans('messages.created', ['model' => trans('models.submission')])
        );
    }

    public function show(Submission $submission): JsonResponse
    {
        $this->authorize('view', $submission);

        return $this->success(
            SubmissionResource::make($submission)->resolve(request()),
            trans('messages.retrieved', ['model' => trans('models.submission')])
        );
    }
}
