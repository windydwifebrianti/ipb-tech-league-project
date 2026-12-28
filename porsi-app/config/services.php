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

    'opencode_go' => [
        'provider' => env('AI_PROVIDER', 'opencode_go'),
        'key' => env('OPENCODE_GO_API_KEY'),
        'base_url' => env('OPENCODE_GO_BASE_URL', 'https://opencode.ai/inference/go/openai/v1'),
        'model' => env('OPENCODE_GO_MODEL'),
        'user_agent' => env('OPENCODE_GO_USER_AGENT', 'Porsi-Prototype/0.3'),
        'timeout' => (int) env('AI_TIMEOUT_SECONDS', 45),
        'max_tool_rounds' => (int) env('AI_MAX_TOOL_ROUNDS', 8),
    ],

];
