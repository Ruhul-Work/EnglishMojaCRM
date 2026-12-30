<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    /*
    | englishmoja.com CRM API: product sync, stock check, stock deduct/restore.
    | live_stock: one switch per partner kind, both off by default.
    |   library (EM_LIVE_STOCK_LIBRARY): library orders check/deduct/restore stock.
    |   teacher (EM_LIVE_STOCK_TEACHER): teacher orders and courtesy copies do.
    | A kind that is off never calls the stock API (operations are only logged as
    | "skipped"). Both off: every book counts as in stock and only the product sync
    | (“ওয়েবসাইট থেকে সিঙ্ক”, for new books) still talks to the website.
    */
    'englishmoja' => [
        'url' => rtrim((string) env('EM_API_URL', 'https://englishmoja.com'), '/'),
        'token' => env('CRM_API_TOKEN'),
        'live_stock' => [
            'library' => (bool) env('EM_LIVE_STOCK_LIBRARY', false),
            'teacher' => (bool) env('EM_LIVE_STOCK_TEACHER', false),
        ],
        // Prefix of every operation_id; must be unique per CRM install.
        // Prefix for operation ids and references sent to the website. Set automatically
        // from APP_URL (crm.englishmoja.com → crm-englishmoja-com), so each copy of the CRM
        // gets its own ids without touching .env. EM_STOCK_OP_PREFIX can still override it.
        'op_prefix' => env('EM_STOCK_OP_PREFIX') ?: (trim((string) preg_replace('/[^a-z0-9]+/', '-',
            strtolower((string) preg_replace('#^https?://(www\.)?#i', '', (string) env('APP_URL', '')))), '-') ?: 'crm'),
        'timeout' => (int) env('EM_API_TIMEOUT', 15),
    ],

    // Steadfast courier: order status by invoice (the "Steadfast থেকে আপডেট" button / crm:steadfast-sync).
    'steadfast' => [
        'url' => env('STEADFAST_URL', 'https://portal.packzy.com/api/v1'),
        'api_key' => env('STEADFAST_API_KEY'),
        'secret_key' => env('STEADFAST_SECRET_KEY'),
        'timeout' => (int) env('STEADFAST_TIMEOUT', 15),
    ],

];
