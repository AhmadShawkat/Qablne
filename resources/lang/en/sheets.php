<?php

return [
    'problem_added' => 'Problem added to the sheet.',
    'problem_removed' => 'Problem removed from the sheet.',
    'problems_reordered' => 'Sheet problems reordered.',
    'problem_already_in_sheet' => 'That problem is already in this sheet.',
    'problem_not_in_sheet' => 'That problem is not in this sheet.',
    'validation' => [
        'title_required' => 'The :model title is required.',
        'title_max' => 'The :model title may not be longer than 255 characters.',
        'description_max' => 'The :model description may not be longer than 2000 characters.',
        'visibility_in' => 'The selected :model visibility is invalid.',
        'question_id_required' => 'A problem is required.',
        'question_id_integer' => 'The problem ID must be an integer.',
        'question_id_exists' => 'The selected problem does not exist.',
        'position_integer' => 'The :model position must be an integer.',
        'position_required' => 'The :model position is required.',
        'position_min' => 'The :model position must be at least 1.',
        'items_required' => 'The :model order is required.',
        'items_array' => 'The :model order must be an array.',
        'items_question_distinct' => 'The :model order must not repeat a problem.',
        'items_position_distinct' => 'The :model order must not repeat a position.',
        'group_id_integer' => 'The :model group must be an integer.',
        'group_id_exists' => 'The selected :model group does not exist.',
    ],
];
