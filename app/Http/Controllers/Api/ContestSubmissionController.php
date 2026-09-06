<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateContestSubmissionRequest;
use App\Http\Resources\SubmissionResource;
use App\Jobs\GradingJob;
use App\Models\Contest;
use App\Services\ContestService;
use App\Services\SubmissionService;
use Illuminate\Http\JsonResponse;

class ContestSubmissionController extends Controller
{
    public function __construct(
        private readonly ContestService $contestService,
        private readonly SubmissionService $submissionService,
    ) {}

    /**
     * POST /api/contests/{contest}/problems/{alias}/submissions — submit to a
     * contest problem. Reuses the normal grading pipeline and records the
     * contest linkage. Only registered participants may submit, and only while
     * the contest is live.
     */
    public function store(CreateContestSubmissionRequest $request, Contest $contest, string $alias): JsonResponse
    {
        $this->authorize('view', $contest);

        $problem = $this->contestService->findProblemByAlias($contest, $alias);
        $participant = $this->contestService->assertCanSubmit($contest, $request->user());

        $submission = $this->submissionService->create([
            'question_id' => $problem->question_id,
            'language_id' => $request->validated('language_id'),
            'source_code' => $request->validated('source_code'),
        ]);

        GradingJob::dispatch($submission);

        $this->contestService->recordContestSubmission($contest, $problem, $participant, $submission);

        return $this->created(
            SubmissionResource::make($submission)->resolve($request),
            trans('messages.created', ['model' => trans('models.submission')])
        );
    }
}
