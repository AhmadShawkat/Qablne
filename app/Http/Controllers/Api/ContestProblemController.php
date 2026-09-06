<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddContestProblemRequest;
use App\Http\Resources\ContestProblemResource;
use App\Http\Resources\ContestProblemSummaryResource;
use App\Models\Contest;
use App\Models\ContestProblem;
use App\Models\Question;
use App\Services\ContestService;
use App\Services\QuestionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContestProblemController extends Controller
{
    public function __construct(
        private readonly ContestService $service,
        private readonly QuestionService $questionService,
    ) {}

    /**
     * GET /api/contests/{contest}/problems — the contest's problem set, gated by
     * the contest-access window (403 while locked).
     */
    public function index(Request $request, Contest $contest): JsonResponse
    {
        $this->authorize('view', $contest);
        $user = $request->user();

        if (! $this->service->canAccessProblems($contest, $user)) {
            return $this->forbidden(trans('contests.problems_locked'));
        }

        $problems = $contest->problems()
            ->with(['question' => fn ($q) => $q
                ->select('questions.id', 'questions.title', 'questions.difficulty')
                ->withExists(['solvedBy as is_solved' => fn (Builder $s) => $s->where('user_id', $user->id)])])
            ->get();

        $data = $problems
            ->map(fn (ContestProblem $problem) => ContestProblemSummaryResource::make($problem)->resolve($request))
            ->all();

        return $this->success(
            $data,
            trans('messages.list_retrieved', ['model' => trans('models.contest_problem')])
        );
    }

    /**
     * GET /api/contests/{contest}/problems/{alias} — the full problem statement,
     * revealed to eligible viewers even if the underlying question is private.
     */
    public function show(Request $request, Contest $contest, string $alias): JsonResponse
    {
        $this->authorize('view', $contest);

        if (! $this->service->canAccessProblems($contest, $request->user())) {
            return $this->forbidden(trans('contests.problems_locked'));
        }

        $problem = $this->service->findProblemByAlias($contest, $alias);
        $problem->setRelation('question', $this->questionService->loadDetail($problem->question));

        return $this->success(
            ContestProblemResource::make($problem)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.contest_problem')])
        );
    }

    public function store(AddContestProblemRequest $request, Contest $contest): JsonResponse
    {
        $this->authorize('manageProblems', $contest);

        // Only questions the actor may see can be added — otherwise a coach could
        // add (and thereby reveal) someone else's private problem.
        $question = Question::findOrFail((int) $request->validated('question_id'));
        $this->authorize('view', $question);

        $problem = $this->service->addProblem(
            $contest,
            (int) $request->validated('question_id'),
            $request->validated('alias'),
            $request->validated('points') !== null ? (int) $request->validated('points') : 1,
            $request->validated('position') !== null ? (int) $request->validated('position') : null,
        );

        $problem->load('question:id,title,difficulty');

        return $this->created(
            ContestProblemSummaryResource::make($problem)->resolve($request),
            trans('messages.created', ['model' => trans('models.contest_problem')])
        );
    }

    public function destroy(Contest $contest, string $alias): JsonResponse
    {
        $this->authorize('manageProblems', $contest);

        $problem = $this->service->findProblemByAlias($contest, $alias);
        $this->service->removeProblem($problem);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.contest_problem')])
        );
    }
}
