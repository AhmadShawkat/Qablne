<?php

namespace App\Services;

use App\Models\Submission;

class SubmissionService extends BaseService
{
    protected string $model = Submission::class;

    public function create(array $data): Submission
    {
        $data['user_id'] = auth()->id();

        return parent::create($data);
    }
}
