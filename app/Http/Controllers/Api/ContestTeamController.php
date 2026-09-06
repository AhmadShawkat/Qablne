<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterTeamRequest;
use App\Http\Resources\ContestTeamResource;
use App\Models\Contest;
use App\Services\ContestService;
use Illuminate\Http\JsonResponse;

class ContestTeamController extends Controller
{
    public function __construct(
        private readonly ContestService $service
    ) {}

    /**
     * POST /api/contests/{contest}/teams — register a team for a team contest.
     */
    public function store(RegisterTeamRequest $request, Contest $contest): JsonResponse
    {
        $this->authorize('register', $contest);

        $team = $this->service->registerTeam(
            $contest,
            $request->validated('name'),
            array_map('intval', $request->validated('member_ids')),
            (int) $request->validated('captain_id'),
            $request->user(),
        );

        return $this->created(
            ContestTeamResource::make($team)->resolve($request),
            trans('contests.team_registered')
        );
    }
}
