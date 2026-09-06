<?php

namespace App\Services;

use App\Models\Contest;
use App\Models\ContestSubmission;
use App\Models\User;
use Carbon\CarbonInterface;

class ContestStandingsService
{
    /**
     * Final verdicts that count as a rejected attempt for penalty purposes.
     * Pending/running submissions are ignored until judged.
     */
    private const PENALIZED = ['wrong_answer', 'compile_error', 'runtime_error', 'tle', 'mle'];

    /**
     * Compute the ICPC scoreboard. `mode` selects real participants (default) or
     * virtual ones, which are scored on their personal clocks and never mix into
     * the real board. During the freeze window a non-privileged viewer does not
     * see verdicts submitted after the freeze — those cells are marked frozen —
     * until the contest ends; the admin and owner always see the live truth.
     *
     * @return array<string, mixed>
     */
    public function compute(Contest $contest, ?User $viewer = null, string $mode = 'real'): array
    {
        $penaltyPerWrong = $contest->penalty_per_wrong;

        $participants = $contest->participants()
            ->with(['user:id,name', 'team:id,name', 'team.members:id,name'])
            ->when(
                $mode === 'virtual',
                fn ($q) => $q->whereNotNull('virtual_started_at'),
                fn ($q) => $q->whereNull('virtual_started_at'),
            )
            ->get();

        $participantIds = $participants->pluck('id')->all();
        $problems = $contest->problems()->get();

        $privileged = $viewer !== null
            && ($viewer->isAdmin() || $contest->created_by === $viewer->id);

        $cutoffTs = $this->freezeCutoffTimestamp($contest, $mode, $privileged);

        $submissions = ContestSubmission::query()
            ->where('contest_submissions.contest_id', $contest->id)
            ->whereIn('contest_submissions.participant_id', $participantIds)
            ->join('submissions', 'submissions.id', '=', 'contest_submissions.submission_id')
            ->orderBy('contest_submissions.submitted_at')
            ->orderBy('contest_submissions.id')
            ->get([
                'contest_submissions.participant_id',
                'contest_submissions.contest_problem_id',
                'contest_submissions.submitted_at',
                'submissions.status',
            ]);

        // [participantId][problemId] => ['solved','wrong','solve_at','frozen']
        $cells = [];
        $firstSolve = []; // [problemId] => ['participant_id','ts']

        foreach ($submissions as $row) {
            $pid = (int) $row->participant_id;
            $probId = (int) $row->contest_problem_id;
            $cell = $cells[$pid][$probId] ?? ['solved' => false, 'wrong' => 0, 'solve_at' => null, 'frozen' => false];

            if ($cell['solved']) {
                continue;
            }

            // Hidden during the freeze: don't reveal the verdict, just flag it.
            if ($cutoffTs !== null && $row->submitted_at->getTimestamp() >= $cutoffTs) {
                $cell['frozen'] = true;
                $cells[$pid][$probId] = $cell;

                continue;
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
            $start = $participant->virtual_started_at ?? $contest->starts_at;
            $solved = 0;
            $penalty = 0;
            $lastSolveMinute = 0;
            $problemCells = [];

            foreach ($problems as $problem) {
                $cell = $cells[$participant->id][$problem->id]
                    ?? ['solved' => false, 'wrong' => 0, 'solve_at' => null, 'frozen' => false];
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
                    'frozen' => $cell['frozen'],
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
            'mode' => $mode,
            'frozen' => $cutoffTs !== null,
            'penalty_per_wrong' => $penaltyPerWrong,
            'rows' => $standings,
        ];
    }

    /**
     * The freeze cutoff timestamp for this view, or null when no freeze applies:
     * only in real mode, with a configured freeze, for a non-privileged viewer,
     * while the contest is inside its freeze window (freeze start .. end).
     */
    private function freezeCutoffTimestamp(Contest $contest, string $mode, bool $privileged): ?int
    {
        if ($mode !== 'real' || $privileged || $contest->freeze_minutes <= 0) {
            return null;
        }

        $freezeStart = $contest->freezeStartsAt();

        if (now()->lt($freezeStart) || now()->gte($contest->ends_at)) {
            return null;
        }

        return $freezeStart->getTimestamp();
    }

    private function minutesBetween(CarbonInterface $start, CarbonInterface $moment): int
    {
        return (int) floor(($moment->getTimestamp() - $start->getTimestamp()) / 60);
    }
}
