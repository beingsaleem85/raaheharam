<?php
/**
 * Marvelous Travel Services — Configuration Template
 * 
 * Instructions:
 * 1. Copy this file to `config.php` in the same directory.
 * 2. Update placeholder values with your production/staging credentials.
 * 3. Never commit `config.php` containing production secrets to public repositories.
 */

return [
    // Site & Environment
    'site' => [
        'site_name'    => 'Marvelous Travel Services',
        'short_name'   => 'MTS',
        'tagline'      => 'Your Trusted Umrah & Travel Partner',
        'base_url'     => 'http://localhost', // or e.g. https://marveloustravelservices.com
        'timezone'     => 'Asia/Karachi',
        'environment'  => 'development', // 'development' or 'production'
    ],

    // Outbound SMTP Settings (PHPMailer)
    'smtp' => [
        'host'       => 'smtp.example.com',
        'port'       => 587,
        'encryption' => 'tls', // 'tls' or 'ssl'
        'username'   => 'smtp_user@example.com',
        'password'   => 'YOUR_SMTP_PASSWORD_HERE',
    ],

    // Mail Routing & Delivery
    'mail' => [
        'from_email'     => 'admin@marveloustravelservices.com',
        'from_name'      => 'Marvelous Travel Services System',
        'to_email'       => 'inquiries@marveloustravelservices.com', // Receiver inbox for alerts
        'subject_prefix' => '[MTS]',
    ],

    // Supabase REST / PostgREST Config
    'supabase' => [
        'url'          => 'https://YOUR_SUPABASE_PROJECT_REF.supabase.co',
        'service_key'  => 'YOUR_SUPABASE_SERVICE_ROLE_KEY',
        'use_fallback' => true, // Fallback to local JSON storage if Supabase is offline/unreachable
        
        // Table Name Constants
        'tables' => [
            'lucky_draw'   => 'lucky_draw_entries',
            'contact'      => 'contact_messages',
            'site_content' => 'site_content',
            'services'     => 'services',
            'guides'       => 'guides',
            'faqs'         => 'faqs',
            'admin_users'  => 'admin_users',
        ],
    ],

    // Umrah Package Lucky Draw Rules
    'lucky_draw' => [
        'entry_fee'           => 500, // PKR
        'max_file_size'       => 1048576, // 1 MB in bytes (1024 * 1024)
        'allowed_types'       => ['image/png', 'image/jpeg', 'image/jpg', 'application/pdf'],
        'rate_limit_per_hour' => 5, // Submissions allowed per IP per hour
        'duplicate_policy'    => 'warn', // 'warn', 'block', or 'allow'
    ],

    // Security Settings
    'security' => [
        'csrf_secret'      => 'CHANGE_THIS_TO_A_RANDOM_LONG_STRING_FOR_HMAC_ENCRYPTION',
        'captcha_enabled'  => false, // true turns on Cloudflare Turnstile for lucky draw (needs both keys below)
        'turnstile_site_key'   => '', // public key, shown in the browser
        'turnstile_secret_key' => '', // secret key, server only: never commit a real value here
        'session_lifetime' => 86400, // 24 hours
        'allowed_origins'  => ['*'], // CORS allowed origins for API
    ],

    // Admin Editor Access Instructions:
    // Passwords are NOT hardcoded. In Phase 5, an installer script or command creates
    // the initial administrator using standard password_hash(PASSWORD_DEFAULT).
];
