<?php

return [
    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'google' => [
        'client_id' => env('GOOGLE_OAUTH_CLIENT_ID'),
        'client_secret' => env('GOOGLE_OAUTH_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_OAUTH_REDIRECT_URI'),
        'result_redirect' => env('GOOGLE_OAUTH_RESULT_REDIRECT'),
    ],

    'github_actions_build' => [
        'secret' => env('GITHUB_ACTIONS_BUILD_SECRET'),
    ],
    'github_actions' => [
        'token' => env('GITHUB_ACTIONS_TOKEN'),
        'repository' => env('GITHUB_ACTIONS_REPOSITORY', 'ShaheenDevs/Cloud-Bistro'),
        'workflow' => env('GITHUB_ACTIONS_MOBILE_BUILD_WORKFLOW', 'mobile-release-build.yml'),
        'ref' => env('GITHUB_ACTIONS_MOBILE_BUILD_REF', 'main'),
    ],

    'postmark' => ['token' => env('POSTMARK_TOKEN')],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'paytm-wallet' => [
        'env' => '',
        'merchant_id' => '',
        'merchant_key' => '',
        'merchant_website' => '',
        'channel' => '',
        'industry_type' => '',
    ],
    'easypaisa' => [
        'env' => '',
        'storeId' => '',
        'hashKey' => '',
    ],
];
