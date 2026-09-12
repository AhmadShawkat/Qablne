<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateSubmissionRequest;
use App\Http\Requests\ListQuestionSubmissionsRequest;
use App\Http\Requests\ListSubmissionsRequest;
use App\Http\Requests\RunSampleRequest;
use App\Http\Resources\GlobalSubmissionResource;
use App\Http\Resources\SampleRunResource;
use App\Http\Resources\SubmissionListResource;
use App\Http\Resources\SubmissionResource;
use App\Jobs\GradingJob;
use App\Models\Question;
use App\Models\Submission;
use App\Models\UserSolvedQuestion;
use App\Services\SubmissionService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class SubmissionController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly SubmissionService $service,
    ) {}

    public function globalIndex(ListSubmissionsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Submission::class);

        $submissions = $this->service->getGlobalFeed(
            $request->validated(),
            $request->user(),
            $this->perPage($request)
        );

        $submissions->through(fn (Submission $submission) => GlobalSubmissionResource::make($submission)
            ->resolve($request));

        return $this->success(
            $submissions,
            trans('messages.list_retrieved', ['model' => trans('models.submission')])
        );
    }

    /**
     * GET /api/questions/{question}/submissions — the public submission feed for
     * a problem (Codeforces-style). Everyone sees each submission's verdict
     * metadata and submitter. Full source_code/stderr is included only when the
     * viewer may see it: their own rows always, and everyone else's only if the
     * viewer is an admin, authored the question, or has solved it themselves.
     */
    public function index(ListQuestionSubmissionsRequest $request, Question $question): JsonResponse
    {
        $user = $request->user();
        $this->authorize('viewAnyForQuestion', [Submission::class, $question]);

        $filters = $request->validated();

        // One existence check for the whole page (no N+1): may the viewer read
        // everyone's source on this problem?
        $solved = UserSolvedQuestion::query()
            ->where('user_id', $user->id)
            ->where('question_id', $question->id)
            ->exists();
        $canSeeAllSource = $user->isAdmin()
            || $question->created_by === $user->id
            || $solved;

        $submissions = $question->submissions()
            ->with('user:id,name')
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                filled($filters['user_id'] ?? null),
                fn ($query) => $query->where('user_id', $filters['user_id'])
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        $submissions->through(function (Submission $submission) use ($canSeeAllSource, $user) {
            // Own rows are always fully visible; others' only when permitted.
            $submission->setAttribute(
                'can_view_source',
                $canSeeAllSource || $submission->user_id === $user->id
            );

            return SubmissionListResource::make($submission)->resolve(request());
        });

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

    public function run(RunSampleRequest $request, Question $question): JsonResponse
    {
        $this->authorize('create', Submission::class);

        try {
            $result = $this->service->runSamples(
                $question,
                (int) $request->validated('language_id'),
                (string) $request->validated('source_code')
            );
        } catch (RuntimeException) {
            return $this->error(
                trans('messages.sample_run_unavailable'),
                503
            );
        }

        return $this->success(
            SampleRunResource::make($result)->resolve($request),
            trans('messages.sample_run_completed')
        );
    }
}
