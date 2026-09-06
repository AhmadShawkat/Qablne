<?php

namespace Database\Factories;

use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContestSubmissionFactory extends Factory
{
    protected $model = ContestSubmission::class;

    public function definition(): array
    {
        return [
            'contest_id' => Contest::factory(),
            'contest_problem_id' => ContestProblem::factory(),
            'submission_id' => Submission::factory(),
            'participant_id' => ContestParticipant::factory(),
            'submitted_at' => now(),
        ];
    }
}
