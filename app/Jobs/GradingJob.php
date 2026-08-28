<?php

namespace App\Jobs;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Services\SubmissionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GradingJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Submission $submission
    ) {}

    public function handle(SubmissionService $service): void
    {
        $service->grade($this->submission);
    }

    public function failed(?Throwable $exception): void
    {
        $submission = $this->submission->fresh();

        if ($submission === null || $submission->status->isFinal()) {
            return;
        }

        $submission->update([
            'status' => SubmissionStatus::RuntimeError,
            'stderr' => 'The grading service could not process this submission.',
        ]);
    }
}
