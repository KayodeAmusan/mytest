<?php

return [
    'launch_ttl_seconds' => (int) env('ASSESSMENT_LAUNCH_TTL', 60),
    'launch_audience' => env('ASSESSMENT_LAUNCH_AUDIENCE', 'auracle-tutorial-hub'),
    'access_token_ttl_minutes' => (int) env('ASSESSMENT_ACCESS_TOKEN_TTL', 60),
    'question_cache_minutes' => min((int) env('ASSESSMENT_QUESTION_CACHE_MINUTES', ((int) env('ALOC_CACHE_TTL_HOURS', 2)) * 60), 2880),
    'public_registration_enabled' => (bool) env('PAST_QUESTIONS_PUBLIC_REGISTRATION', false),
    'aloc' => [
        'base_url' => env('ALOC_BASE_URL', 'https://dev.aloc.com.ng/api/v1'),
        'api_key' => env('ALOC_API_KEY'),
        'enabled' => (bool) env('PAST_QUESTIONS_PROVIDER_ENABLED', false),
        'timeout_seconds' => (int) env('ALOC_REQUEST_TIMEOUT', env('ALOC_TIMEOUT_SECONDS', 10)),
        'connect_timeout_seconds' => (int) env('ALOC_CONNECT_TIMEOUT', env('ALOC_CONNECT_TIMEOUT_SECONDS', 3)),
        'max_attempts' => (int) env('ALOC_MAX_ATTEMPTS', ((int) env('ALOC_MAX_RETRIES', 2)) + 1),
        'circuit_failure_threshold' => (int) env('ALOC_CIRCUIT_BREAKER_FAILURES', 5),
        'circuit_open_minutes' => (int) env('ALOC_CIRCUIT_BREAKER_MINUTES', 2),
        'explanations_enabled' => (bool) env('ALOC_EXPLANATIONS_ENABLED', false),
        'similar_questions_enabled' => (bool) env('ALOC_SIMILAR_QUESTIONS_ENABLED', false),
        'provider_trends_enabled' => (bool) env('ALOC_PROVIDER_TRENDS_ENABLED', false),
    ],
    'flutterwave' => [
        'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com'),
        'redirect_url' => env('FLUTTERWAVE_REDIRECT_URL', 'https://mytest.auracle.ng/payment/callback'),
    ],
];
