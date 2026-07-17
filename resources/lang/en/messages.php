<?php

return [
    'retrieved'      => ':model retrieved successfully',
    'list_retrieved' => ':model list retrieved successfully',
    'creation_form'  => ':model creation form retrieved successfully',
    'created'        => ':model created successfully',
    'updated'        => ':model updated successfully',
    'deleted'        => ':model deleted successfully',

    'validation' => [
        'name_required' => 'The :model name is required',
        'name_string'   => 'The :model name must be text',
        'name_max'      => 'The :model name may not be longer than 255 characters',
        'name_unique'   => 'A :model with this name already exists',

        'website_url'   => 'The :model website must be a valid URL',
        'website_max'   => 'The :model website may not be longer than 500 characters',
        'logo_path_string' => 'The :model logo path must be text',
        'logo_path_max' => 'The :model logo path may not be longer than 500 characters',
    ],
];
