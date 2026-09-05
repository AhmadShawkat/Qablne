<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'piston' => [
        'base_url' => env('PISTON_URL'),
        'compile_timeout_ms' => env('PISTON_COMPILE_TIMEOUT_MS', 10_000),

        // Piston runtimes whose run script executes only the first file (e.g.
        // Java's single-file source mode: `java Main.java`). For OOP questions
        // in these languages the admin driver harness and the student code
        // cannot be sent as two files — they must be merged into one source
        // file. Comma-separated list of piston_language values.
        'single_file_languages' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('PISTON_SINGLE_FILE_LANGUAGES', 'java'))
        ))),
    ],

];
