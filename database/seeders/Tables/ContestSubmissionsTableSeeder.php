<?php

namespace Database\Seeders\Tables;

use App\Models\ContestSubmission;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContestSubmissionsTableSeeder extends Seeder
{
    public function run(): void
    {
        $runningContest = SeedLookup::contest('Algorithms Live Round');
        $runningQuestion = SeedLookup::question('Two Sum Indices');
        $studentOne = SeedLookup::user('student@example.com');
        ContestSubmission::create([
            'contest_id' => $runningContest,
            'contest_problem_id' => $this->problem($runningContest, $runningQuestion),
            'submission_id' => $this->acceptedSubmission($studentOne, $runningQuestion),
            'participant_id' => $this->individualParticipant($runningContest, $studentOne),
            'submitted_at' => now()->subMinutes(20),
        ]);

        $teamContest = SeedLookup::contest('Team Championship Archive');
        $teamQuestion = SeedLookup::question('First Occurrence in Sorted Array');
        $studentTwo = SeedLookup::user('student2@example.com');
        ContestSubmission::create([
            'contest_id' => $teamContest,
            'contest_problem_id' => $this->problem($teamContest, $teamQuestion),
            'submission_id' => $this->acceptedSubmission($studentTwo, $teamQuestion),
            'participant_id' => SeedLookup::id('contest_participants', 'team_id', SeedLookup::id('contest_teams', 'name', 'Binary Brigade')),
            'submitted_at' => now()->subHours(3),
        ]);
    }

    private function problem(int $contestId, int $questionId): int
    {
        return (int) DB::table('contest_problems')->where('contest_id', $contestId)->where('question_id', $questionId)->value('id');
    }

    private function acceptedSubmission(int $userId, int $questionId): int
    {
        return (int) DB::table('submissions')->where('user_id', $userId)->where('question_id', $questionId)->where('status', 'accepted')->value('id');
    }

    private function individualParticipant(int $contestId, int $userId): int
    {
        return (int) DB::table('contest_participants')->where('contest_id', $contestId)->where('user_id', $userId)->value('id');
    }
}
