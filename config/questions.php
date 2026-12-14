<?php

return [
    'editorial_enabled' => env('QUESTIONS_EDITORIAL_ENABLED', false),
    'editorial_mfa_in_tests' => false,
    'official_catalog_only' => env('APP_ENV', 'production') !== 'testing',
    'local_content' => env('QUESTIONS_LOCAL_CONTENT', false),
];
