<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ContestSubmission;
use Carbon\CarbonInterface;

class ContestStandingsService
{
    /**
     * Final verdicts that count as a rejected attempt for penalty purposes.
     * Pending/running submissions are ignored until judged.
     */
    private const PENALIZED = ['wrong_answer', 'compile_error', 'runtime_error', 'tle', 'mle'];

    /**
     * Compute the ICPC scoreboard for a contest: rank by problems solved
     * (desc), then total penalty (asc), then earliest last-solve. Penalty for a
     * solved problem = minutes from the participant's start + penalty_per_wrong ×
     * rejected attempts before the solve. Unsolved problems contribute nothing.
     *
     * @return array<string, mixed>
     */
    public function compute(Contest $contest): array
    {
        $penaltyPerWrong = $contest->penalty_per_wrong;

        $participants = $contest->participants()
            ->with(['user:id,name', 'team:id,name', 'team.members:id,name'])
            ->get();
        $problems = $contest->problems()->get();

        $rows = ContestSubmission::query()
            ->where('contest_submissions.contest_id', $contest->id)
            ->join('submissions', 'submissions.id', '=', 'contest_submissions.submission_id')
            ->orderBy('contest_submissions.submitted_at')
            ->orderBy('contest_submissions.id')
            ->get([
                'contest_submissions.participant_id',
                'contest_submissions.contest_problem_id',
                'contest_submissions.submitted_at',
                'submissions.status',
            ]);

        // [participantId][problemId] => ['solved'=>bool, 'wrong'=>int, 'solve_at'=>Carbon|null]
        $cells = [];
        // [problemId] => ['participant_id'=>int, 'ts'=>int] — earliest accept
        $firstSolve = [];

        foreach ($rows as $row) {
            $pid = (int) $row->participant_id;
            $probId = (int) $row->contest_problem_id;
            $cell = $cells[$pid][$probId] ?? ['solved' => false, 'wrong' => 0, 'solve_at' => null];

            if ($cell['solved']) {
                continue; // attempts after the solve don't count
            }

            if ($row->status === 'accepted') {
                $cell['solved'] = true;
                $cell['solve_at'] = $row->submitted_at;

                $ts = $row->submitted_at->getTimestamp();
                if (! isset($firstSolve[$probId]) || $ts < $firstSolve[$probId]['ts']) {
                    $firstSolve[$probId] = ['participant_id' => $pid, 'ts' => $ts];
                }
            } elseif (in_array($row->status, self::PENALIZED, true)) {
                $cell['wrong']++;
            }

            $cells[$pid][$probId] = $cell;
        }

        $standings = [];

        foreach ($participants as $participant) {
            $start = $this->participantStart($contest, $participant->virtual_started_at);
            $solved = 0;
            $penalty = 0;
            $lastSolveMinute = 0;
            $problemCells = [];

            foreach ($problems as $problem) {
                $cell = $cells[$participant->id][$problem->id] ?? ['solved' => false, 'wrong' => 0, 'solve_at' => null];
                $solveMinute = null;
                $isFirst = false;

                if ($cell['solved']) {
                    $solved++;
                    $solveMinute = $this->minutesBetween($start, $cell['solve_at']);
                    $penalty += $solveMinute + $penaltyPerWrong * $cell['wrong'];
                    $lastSolveMinute = max($lastSolveMinute, $solveMinute);
                    $isFirst = isset($firstSolve[$problem->id])
                        && $firstSolve[$problem->id]['participant_id'] === $participant->id;
                }

                $problemCells[$problem->alias] = [
                    'attempts' => $cell['wrong'] + ($cell['solved'] ? 1 : 0),
                    'solved' => $cell['solved'],
                    'solve_time' => $solveMinute,
                    'is_first_solve' => $isFirst,
                ];
            }

            $standings[] = [
                'participant' => [
                    'id' => (int) $participant->id,
                    'type' => $participant->type->value,
                    'user' => $participant->user
                        ? ['id' => (int) $participant->user->id, 'name' => $participant->user->name]
                        : null,
                    'team' => $participant->team
                        ? [
                            'id' => (int) $participant->team->id,
                            'name' => $participant->team->name,
                            'members' => $participant->team->members
                                ->map(fn ($m) => ['id' => (int) $m->id, 'name' => $m->name])
                                ->values()
                                ->all(),
                        ]
                        : null,
                ],
                'solved' => $solved,
                'penalty' => $penalty,
                '_last' => $lastSolveMinute,
                '_pid' => (int) $participant->id,
                'problems' => $problemCells,
            ];
        }

        usort($standings, fn ($a, $b) => [$b['solved'], $a['penalty'], $a['_last'], $a['_pid']]
            <=> [$a['solved'], $b['penalty'], $b['_last'], $b['_pid']]);

        // Standard competition ranking: equal (solved, penalty) share a rank.
        $rank = 0;
        $index = 0;
        $prev = null;
        foreach ($standings as &$row) {
            $index++;
            if ($prev === null || $prev['solved'] !== $row['solved'] || $prev['penalty'] !== $row['penalty']) {
                $rank = $index;
            }
            $row['rank'] = $rank;
            $prev = $row;
            unset($row['_last'], $row['_pid']);
        }
        unset($row);

        return [
            'contest_id' => (int) $contest->id,
            'penalty_per_wrong' => $penaltyPerWrong,
            'rows' => $standings,
        ];
    }

    private function participantStart(Contest $contest, ?CarbonInterface $virtualStart): CarbonInterface
    {
        return $virtualStart ?? $contest->starts_at;
    }

    private function minutesBetween(CarbonInterface $start, CarbonInterface $moment): int
    {
        return (int) floor(($moment->getTimestamp() - $start->getTimestamp()) / 60);
    }
}
