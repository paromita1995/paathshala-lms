<?php

use App\Live\Providers\JitsiProvider;
use App\Live\Providers\MockProvider;

return [
    'default_timezone' => env('LMS_DEFAULT_TIMEZONE', 'Asia/Kolkata'),

    // Shows the seeded accounts on the login page. Leave off everywhere except a demo.
    'show_demo_accounts' => (bool) env('LMS_SHOW_DEMO_ACCOUNTS', false),

    'max_upload_kb' => (int) env('LMS_MAX_UPLOAD_KB', 10240),

    'live' => [
        'default_provider' => env('LIVE_PROVIDER', 'mock'),

        'providers' => array_filter([
            'jitsi' => JitsiProvider::class,
            'mock' => env('LIVE_MOCK_ENABLED', false) ? MockProvider::class : null,
        ]),

        'jitsi' => [
            'domain' => env('JITSI_DOMAIN', 'meet.jit.si'),
            // Only for a self-hosted Jitsi with token authentication. Never sent to the browser.
            'app_id' => env('JITSI_APP_ID'),
            'app_secret' => env('JITSI_APP_SECRET'),
        ],

        'mock' => [
            'webhook_secret' => env('LIVE_MOCK_WEBHOOK_SECRET'),
        ],

        // A class can be started this long before its scheduled start.
        'start_early_minutes' => 15,
        // A live class accepts joins, and stays open, this long after its scheduled end.
        'overrun_minutes' => 30,
        'webhook_tolerance_seconds' => 300,
    ],

    'attendance' => [
        'late_after_minutes' => 10,
        // Share of the class a student must be connected for to count as present.
        'present_percent' => 60,
    ],
];
