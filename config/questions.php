<?php

$preview = env('APP_ENV') === 'preview';
$authorization = $preview ? env('QUESTIONS_PREVIEW_AUTHORIZATION') : null;
$papers = is_string($authorization) && trim($authorization) !== '';

return [
    'editorial_enabled' => env('QUESTIONS_EDITORIAL_ENABLED', false),
    'editorial_mfa_in_tests' => false,
    'public_preview' => $preview,
    'preview_authorization' => $authorization,
    'preview_papers' => $papers,
    'preview_password_reset' => $papers && env('QUESTIONS_PREVIEW_PASSWORD_RESET', false) === true,
    'official_catalog_only' => $papers || ! in_array(env('APP_ENV', 'production'), ['testing', 'preview'], true),
    'local_content' => env('QUESTIONS_LOCAL_CONTENT', false),
];
