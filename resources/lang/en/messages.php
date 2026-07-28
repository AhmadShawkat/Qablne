<?php

return [
    'retrieved'      => ':model retrieved successfully',
    'list_retrieved' => ':model list retrieved successfully',
    'creation_form'  => ':model creation form retrieved successfully',
    'created'        => ':model created successfully',
    'updated'        => ':model updated successfully',
    'deleted'        => ':model deleted successfully',

    'models' => [
        'company_question' => 'Company–Question Link',
    ],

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

        // ── provider profile ──
        'hour_price_required' => 'The :model hour price is required',
        'hour_price_numeric'  => 'The :model hour price must be a number',
        'hour_price_min'      => 'The :model hour price must be at least 0',
        'currency_required'   => 'The :model currency is required',
        'currency_size'       => 'The :model currency must be exactly 3 characters',
        'phone_number_required' => 'The :model phone number is required',
        'phone_number_string'   => 'The :model phone number must be a string',
        'phone_number_max'      => 'The :model phone number may not be longer than :max characters',
        'years_experience_integer' => 'The :model years experience must be an integer',
        'years_experience_min'     => 'The :model years experience must be at least 0',
        'is_active_boolean'        => 'The :model active status must be true or false',

        // ── provider availability ──
        'start_time_required' => 'The start time is required',
        'start_time_date_format' => 'The start time must be in the format H:i',
        'end_time_required'      => 'The end time is required',
        'end_time_date_format'   => 'The end time must be in the format H:i',
        'end_time_after'         => 'The end time must be later than the start time',
        'day_of_week_integer'       => 'The day of the week must be an integer',
        'day_of_week_between'       => 'The day of the week must be between 0 and 6',
        'specific_date_date'       => 'The specific date must be a valid date',
        'specific_date_required_if'=> 'The specific date is required when the slot is not recurring',
        'day_of_week_required_if'  => 'The day of the week is required when the slot is recurring',
        'is_recurring_boolean'     => 'The recurring flag must be true or false',
        'no_provider_profile' => 'You do not have a provider profile.',
        'is_recurring_required' => 'The recurring flag is required',

        // ── question library ──
        'search_string'              => 'The :model search must be a string.',
        'sort_by_string'             => 'The :model sort field must be a string.',
        'sort_by_in'                 => 'The selected :model sort field is invalid.',
        'sort_dir_string'            => 'The :model sort direction must be a string.',
        'sort_dir_in'                => 'The selected :model sort direction is invalid.',
        'question_difficulty_string' => 'The :model difficulty must be a string.',
        'question_type_string'       => 'The :model type must be a string.',
        'question_tag_integer'       => 'The :model tag ID must be an integer.',
        'question_tag_min'           => 'The :model tag ID must be a positive integer.',
        'question_tag_exists'        => 'The selected :model tag does not exist.',
        'question_company_integer'   => 'The :model company ID must be an integer.',
        'question_company_min'       => 'The :model company ID must be a positive integer.',
        'question_company_exists'    => 'The selected :model company does not exist.',
        'page_integer'               => 'The :model page must be an integer.',
        'page_min'                   => 'The :model page must be a positive integer.',
        'per_page_integer'           => 'The :model per page value must be an integer.',
        'per_page_min'               => 'The :model per page value must be a positive integer.',
        'per_page_max'               => 'The :model per page value may not be greater than 100.',
        // ── question ──
        'title_required'             => 'The :model title is required',
        'title_unique'               => 'A :model with this title already exists',
        'question_type_required'     => 'The :model type is required',
        'question_type_in'           => 'The selected :model type is invalid',
        'statement_required'         => 'The :model statement is required',
        'difficulty_required'        => 'The :model difficulty is required',
        'difficulty_in'              => 'The selected :model difficulty is invalid',
        'tag_not_found'              => 'One or more tags do not exist',
        'company_not_found'          => 'One or more companies do not exist',

        // ── company_question (pivot) ──
        'company_id_required'            => 'The :model company is required',
        'company_id_integer'             => 'The :model company ID must be an integer',
        'company_id_exists'              => 'The selected :model company does not exist',
        'question_id_required'           => 'The :model question is required',
        'question_id_integer'            => 'The :model question ID must be an integer',
        'question_id_exists'             => 'The selected :model question does not exist',
        'company_question_already_exists'=> 'This :model combination already exists',

        // ── question_tag ──
        'tag_id_required'            => 'The :model tag is required',
        'tag_id_exists'              => 'The selected :model tag does not exist',
        'tag_unique_for_question'    => 'This :model tag is already linked to the question',

        // ── user_solved_question ──
        'user_id_required'         => 'The user field is required.',
        'user_id_exists'           => 'The selected user does not exist.',
        'user_id_integer'          => 'The user must be an integer.',
        'question_id_unique'       => 'This question has already been solved by this user.',
        'submission_id_exists'     => 'The selected submission does not exist.',
        'submission_id_integer'    => 'The submission must be an integer.',

        // ── submission ──
        'language_required'        => 'The :model language is required.',
        'language_string'          => 'The :model language must be text.',
        'language_max'             => 'The :model language may not be longer than 30 characters.',
        'source_code_required'     => 'The :model source code is required.',
        'source_code_string'       => 'The :model source code must be text.',
    ],
];
