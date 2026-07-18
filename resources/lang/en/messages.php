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

        'email_required' => 'The :model email is required',
        'email_email'    => 'The :model email must be a valid email address',
        'email_unique'   => 'This :model email is already taken',

        'password_required' => 'The :model password is required',

        'role_required' => 'The :model role is required',
        'role_enum'     => 'The selected :model role is invalid',

        'status_required' => 'The :model status is required',
        'status_enum'    => 'The selected :model status is invalid',

        'website_url'   => 'The :model website must be a valid URL',
        'website_max'   => 'The :model website may not be longer than 500 characters',
        'logo_path_string' => 'The :model logo path must be text',
        'logo_path_max' => 'The :model logo path may not be longer than 500 characters',

        'bio_string'     => 'The :model bio must be text',
        'bio_max'        => 'The :model bio may not be longer than :max characters',
        'linkedin_url_url' => 'The :model LinkedIn URL must be a valid URL',
        'linkedin_url_max' => 'The :model LinkedIn URL may not be longer than :max characters',
        'github_url_url'   => 'The :model GitHub URL must be a valid URL',
        'github_url_max'   => 'The :model GitHub URL may not be longer than :max characters',
    ],
];
