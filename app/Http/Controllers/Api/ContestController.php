<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListContestsRequest;
use App\Http\Requests\StoreContestRequest;
use App\Http\Requests\UpdateContestRequest;
use App\Http\Resources\ContestDetailResource;
use App\Http\Resources\ContestSummaryResource;
use App\Models\Contest;
use App\Services\ContestService;
use App\Services\ContestStandingsService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContestController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly ContestService $service,
        private readonly ContestStandingsService $standingsService,
    ) {}

    public function index(ListContestsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Contest::class);

        $contests = $this->service->getAllVisible(
            $request->user(),
            $request->validated(),
            $this->perPage($request)
        );

        $contests->through(
            fn (Contest $contest) => ContestSummaryResource::make($contest)->resolve($request)
        );

        return $this->success(
            $contests,
            trans('messages.list_retrieved', ['model' => trans('models.contest')])
        );
    }

    public function show(Request $request, Contest $contest): JsonResponse
    {
        $this->authorize('view', $contest);

        $contest->loadCount('participants')->load('creator:id,name');
        $contest->setAttribute('is_registered', $this->service->isParticipant($contest, $request->user()));
        $contest->setAttribute('can_access_problems', $this->service->canAccessProblems($contest, $request->user()));

        return $this->success(
            ContestDetailResource::make($contest)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.contest')])
        );
    }

    public function store(StoreContestRequest $request): JsonResponse
    {
        $this->authorize('create', Contest::class);

        $contest = $this->service->createForOwner($request->validated(), $request->user());

        return $this->created(
            ContestSummaryResource::make($contest->loadCount('participants'))->resolve($request),
            trans('messages.created', ['model' => trans('models.contest')])
        );
    }

    public function update(UpdateContestRequest $request, Contest $contest): JsonResponse
    {
        $this->authorize('update', $contest);

        $contest = $this->service->updateForOwner($contest, $request->validated(), $request->user());
        $contest->loadCount('participants')->load('creator:id,name');
        $contest->setAttribute('is_registered', $this->service->isParticipant($contest, $request->user()));
        $contest->setAttribute('can_access_problems', $this->service->canAccessProblems($contest, $request->user()));

        return $this->success(
            ContestDetailResource::make($contest)->resolve($request),
            trans('messages.updated', ['model' => trans('models.contest')])
        );
    }

    public function destroy(Contest $contest): JsonResponse
    {
        $this->authorize('delete', $contest);

        $this->service->delete($contest);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.contest')])
        );
    }

    public function register(Request $request, Contest $contest): JsonResponse
    {
        $this->authorize('register', $contest);

        $this->service->registerIndividual($contest, $request->user());

        return $this->success(null, trans('contests.registered'));
    }

    /**
     * GET /api/contests/{contest}/standings — the ICPC scoreboard. `?mode=virtual`
     * scores virtual participants on their own clocks; the default real board is
     * frozen for non-privileged viewers during the freeze window.
     */
    public function standings(Request $request, Contest $contest): JsonResponse
    {
        $this->authorize('view', $contest);

        $mode = $request->query('mode') === 'virtual' ? 'virtual' : 'real';

        return $this->success(
            $this->standingsService->compute($contest, $request->user(), $mode),
            trans('contests.standings_retrieved')
        );
    }

    /**
     * POST /api/contests/{contest}/virtual/start — begin a personal virtual run.
     */
    public function virtualStart(Request $request, Contest $contest): JsonResponse
    {
        $this->authorize('view', $contest);

        $this->service->startVirtual($contest, $request->user());

        return $this->success(null, trans('contests.virtual_started'));
    }
}
