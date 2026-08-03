<?php

return [
    'validation' => [
        'name_max' => 'The :model name may not be longer than 100 characters.',
        'iso_code_required' => 'The :model ISO code is required.',
        'iso_code_string' => 'The :model ISO code must be text.',
        'iso_code_size' => 'The :model ISO code must be exactly 2 characters.',
        'iso_code_format' => 'The :model ISO code must contain 2 letters.',
        'iso_code_unique' => 'A :model with this ISO code already exists.',
        'dial_code_required' => 'The :model dial code is required.',
        'dial_code_string' => 'The :model dial code must be text.',
        'dial_code_max' => 'The :model dial code may not be longer than 6 characters.',
        'dial_code_format' => 'The :model dial code must start with + and contain only digits.',
    ],
];
