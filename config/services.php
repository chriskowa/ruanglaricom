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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'garmin' => [
        'client_id' => env('GARMIN_CLIENT_ID'),
        'client_secret' => env('GARMIN_CLIENT_SECRET'),
        'redirect' => env('GARMIN_REDIRECT_URI'),
        'training_api_enabled' => (bool) env('GARMIN_TRAINING_API_ENABLED', false),
        'webhook_secret' => env('GARMIN_WEBHOOK_SECRET'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-6-astra'),
        'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4.1'),
        'vision_model' => env('OPENAI_VISION_MODEL', 'gpt-6-luna'),
        'moderation_model' => env('OPENAI_MODERATION_MODEL', 'gpt-6-luna'),
        'blog_model' => env('OPENAI_BLOG_MODEL', env('OPENAI_MODEL', 'gpt-6-astra')),
        'endpoint' => env('OPENAI_ENDPOINT', 'responses'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 180),
    ],

    'tavily' => [
        'api_key' => env('TAVILY_API_KEY'),
    ],

    'tinymce' => [
        'api_key' => env('TINYMCE_API_KEY'),
    ],

    'mapbox' => [
        'token' => env('MAPBOX_TOKEN'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY_v3') ?: env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY_v3') ?: env('RECAPTCHA_SECRET_KEY'),
        'is_v3' => (bool) (env('RECAPTCHA_SITE_KEY_v3') || env('RECAPTCHA_SECRET_KEY_v3')),
        'min_score' => (float) env('RECAPTCHA_MIN_SCORE', 0.5),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
    ],

    'rajaongkir' => [
        'key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://api.rajaongkir.com/starter/'),
    ],

    'unsplash' => [
        'access_key' => env('UNSPLASH_ACCESS_KEY'),
    ],

    'google_cse' => [
        'api_key' => env('GOOGLE_CSE_KEY'),
        'cx' => env('GOOGLE_CSE_CX', '86d9c75217d214ff0'),
    ],

];
