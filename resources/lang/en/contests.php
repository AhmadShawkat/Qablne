<?php

return [
    'registered' => 'You are registered for this contest.',
    'already_registered' => 'You are already registered for this contest.',
    'team_registration_required' => 'This is a team contest; register a team instead.',
    'problem_already_added' => 'That problem is already in this contest.',
    'alias_taken' => 'That problem letter is already used in this contest.',
    'problem_not_found' => 'No problem with that letter in this contest.',
    'problems_locked' => 'The contest problems are not available yet.',
    'validation' => [
        'title_required' => 'The :model title is required.',
        'title_max' => 'The :model title may not be longer than 255 characters.',
        'starts_at_required' => 'The :model start time is required.',
        'starts_at_future' => 'The :model start time must be now or in the future.',
        'ends_at_required' => 'The :model end time is required.',
        'ends_after_start' => 'The :model end time must be after the start time.',
        'freeze_integer' => 'The :model freeze minutes must be an integer.',
        'freeze_exceeds_duration' => 'The :model freeze window cannot exceed the contest duration.',
        'penalty_integer' => 'The :model penalty must be an integer.',
        'status_in' => 'The selected :model status is invalid.',
        'question_id_required' => 'A problem is required.',
        'question_id_exists' => 'The selected problem does not exist.',
        'alias_format' => 'The problem letter must be 1–3 letters.',
        'points_integer' => 'The :model points must be an integer.',
        'points_min' => 'The :model points must be at least 1.',
    ],
];
