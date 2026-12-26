<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication methods
    |--------------------------------------------------------------------------
    | Phone OTP and email/password can be enabled independently. A method that
    | is enabled but has no working delivery provider fails closed: the UI says
    | the method is unavailable instead of pretending a code/email was sent.
    */
    'auth' => [
        'phone_otp' => (bool) env('AUTH_PHONE_OTP', true),
        'email_password' => (bool) env('AUTH_EMAIL_PASSWORD', true),
        'default_country_code' => env('AUTH_DEFAULT_COUNTRY_CODE', '91'),
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN', 60),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'max_sends_per_challenge' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | SMS delivery
    |--------------------------------------------------------------------------
    | "dev_outbox" writes messages to storage/app/private/dev-sms/outbox.log and is
    | refused outside local/testing. "twilio" uses the Twilio REST API.
    | "fast2sms" sends the DLT-approved OTP template through Fast2SMS (India). "none"
    | disables phone OTP delivery entirely.
    */
    'sms' => [
        'driver' => env('SMS_DRIVER', 'none'),
        'twilio' => [
            'sid' => env('TWILIO_SID'),
            'token' => env('TWILIO_TOKEN'),
            'from' => env('TWILIO_FROM'),
        ],
        // Fast2SMS DLT route: the text comes from the template registered as SMS_MESSAGE_ID.
        'fast2sms' => [
            'url' => env('SMS_API_URL', 'https://www.fast2sms.com/dev/bulkV2'),
            'api_key' => env('SMS_API_KEY'),
            'sender_id' => env('SMS_SENDER_ID'),
            'message_id' => env('SMS_MESSAGE_ID'),
            // Value for the template's second {#VAR#} (before "-ONE ADVERTISERS").
            'second_var' => env('SMS_OTP_VAR2', 'MD Job India'),
        ],
    ],

    'uploads' => [
        'cv_max_kb' => 5 * 1024,
        'post_image_max_kb' => 4 * 1024,
        'verification_doc_max_kb' => 5 * 1024,
        'post_image_max_edge' => 1600,
        'gallery_max_images' => 6,
    ],

    // Video posts are transcoded in the background (queue) into an adaptive
    // HLS ladder so they start fast and keep playing on slow connections.
    // Without a working ffmpeg the video option is hidden (fail closed).
    'video' => [
        'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
        'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
        // Keep below PHP upload_max_filesize / post_max_size.
        'max_upload_kb' => (int) env('VIDEO_MAX_UPLOAD_KB', 35 * 1024),
        'max_duration_seconds' => (int) env('VIDEO_MAX_DURATION', 180),
        'timeout_seconds' => (int) env('VIDEO_TRANSCODE_TIMEOUT', 900),
        'threads' => (int) env('VIDEO_THREADS', 2),
        // x264 preset: slower = smaller files for the same quality.
        'preset' => env('VIDEO_PRESET', 'slow'),
        // Rendition ladder (never upscaled beyond the source height).
        'renditions' => [
            ['height' => 240, 'crf' => 28, 'maxrate' => 300, 'audio' => 48, 'channels' => 1],
            ['height' => 360, 'crf' => 27, 'maxrate' => 600, 'audio' => 64, 'channels' => 1],
            ['height' => 480, 'crf' => 26, 'maxrate' => 1000, 'audio' => 96, 'channels' => 2],
            ['height' => 720, 'crf' => 25, 'maxrate' => 1800, 'audio' => 96, 'channels' => 2],
        ],
        'segment_seconds' => 4,
    ],

    // Defaults used until an admin saves the settings page.
    'moderation' => [
        'jobs_require_review' => true,
        'posts_require_review' => true,
        'verified_employers_bypass_review' => false,
        'default_job_lifetime_days' => 45,
    ],

    'retention' => [
        'otp_days' => (int) env('RETENTION_OTP_DAYS', 7),
        'closed_application_cv_share_days' => 90,
    ],

    'admin' => [
        'idle_timeout_minutes' => (int) env('ADMIN_IDLE_TIMEOUT', 30),
        // Staff may sign in with mobile number + SMS code (needs a working SMS driver).
        // Set ADMIN_PHONE_OTP=false to allow password sign-in only for staff.
        'phone_otp' => (bool) env('ADMIN_PHONE_OTP', true),
        // Used only by AdminAccountSeeder. Keep the real values in .env, never in code.
        'seed_email' => env('ADMIN_SEED_EMAIL'),
        'seed_phone' => env('ADMIN_SEED_PHONE'),
        'seed_password' => env('ADMIN_SEED_PASSWORD'),
        'seed_name' => env('ADMIN_SEED_NAME', 'Administrator'),
    ],

    // Local test sign-ins (DemoAccountsSeeder). Never seeded in production;
    // skipped unless a password and at least one phone/email are set in .env.
    'demo_accounts' => [
        'password' => env('DEMO_ACCOUNT_PASSWORD'),
        'seeker_phone' => env('DEMO_SEEKER_PHONE'),
        'seeker_email' => env('DEMO_SEEKER_EMAIL'),
        'employer_phone' => env('DEMO_EMPLOYER_PHONE'),
        'employer_email' => env('DEMO_EMPLOYER_EMAIL'),
    ],

    // Shows the "sample data" banner and labels while synthetic seed records are published.
    'demo_notice' => (bool) env('DEMO_NOTICE', true),

    // Demo content is never seeded in production unless explicitly allowed.
    'allow_demo_seed' => (bool) env('MDJOB_ALLOW_DEMO_SEED', false),

    'pending_action_ttl_minutes' => 15,

    'countries' => [
        'IN' => ['en' => 'India', 'hi' => 'भारत', 'flag' => '🇮🇳'],
        'AE' => ['en' => 'United Arab Emirates', 'hi' => 'संयुक्त अरब अमीरात', 'flag' => '🇦🇪'],
        'SA' => ['en' => 'Saudi Arabia', 'hi' => 'सऊदी अरब', 'flag' => '🇸🇦'],
        'QA' => ['en' => 'Qatar', 'hi' => 'क़तर', 'flag' => '🇶🇦'],
        'GB' => ['en' => 'United Kingdom', 'hi' => 'यूनाइटेड किंगडम', 'flag' => '🇬🇧'],
        'SG' => ['en' => 'Singapore', 'hi' => 'सिंगापुर', 'flag' => '🇸🇬'],
        'CA' => ['en' => 'Canada', 'hi' => 'कनाडा', 'flag' => '🇨🇦'],
        'OM' => ['en' => 'Oman', 'hi' => 'ओमान', 'flag' => '🇴🇲'],
        'KW' => ['en' => 'Kuwait', 'hi' => 'कुवैत', 'flag' => '🇰🇼'],
        'DE' => ['en' => 'Germany', 'hi' => 'जर्मनी', 'flag' => '🇩🇪'],
    ],
];
