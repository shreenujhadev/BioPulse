<?php
// config/env.example.php
// Copy this file to config/env.php for local setups, or set these as environment variables in production.
// NEVER commit config/env.php or real secrets to version control.
return [
    // Google Gemini API (backend-only, used by AI Meal Planner)
    'AI_API_KEY' => getenv('GEMINI_API_KEY') ?: 'YOUR_GEMINI_API_KEY_HERE',
    'AI_API_URL' => getenv('GEMINI_API_URL') ?: 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=',

    // SSL verification for cURL (keep true in production; set false only if local XAMPP lacks CA certs)
    'CURL_SSL_VERIFY' => true,

    // Database (supports DB_* or Railway's MYSQL* environment variables)
    'DB_HOST' => getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: 'localhost'),
    'DB_PORT' => (int)(getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: 3306)),
    'DB_NAME' => getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'biopulse'),
    'DB_USER' => getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'),
    'DB_PASS' => getenv('DB_PASS') ?: (getenv('MYSQLPASSWORD') ?: ''),

    // Application URL & hashing salt (set APP_URL to your public HTTPS URL in production)
    'APP_NAME'      => 'BioPulse',
    'APP_ENV'       => getenv('APP_ENV') ?: 'local',
    'APP_URL'       => getenv('APP_URL') ?: 'http://127.0.0.1:8000',
    'APP_SALT'      => getenv('APP_SALT') ?: 'CHANGE_ME_TO_A_RANDOM_SECRET_STRING',
    'AI_RATE_LIMIT' => 15, // max AI meal plan requests per user per 10 minutes

    // SMTP Email (required for email verification & password reset delivery)
    'SMTP_HOST'      => getenv('SMTP_HOST') ?: '',
    'SMTP_PORT'      => (int)(getenv('SMTP_PORT') ?: 587),
    'SMTP_USER'      => getenv('SMTP_USER') ?: '',
    'SMTP_PASS'      => getenv('SMTP_PASS') ?: '',
    'SMTP_SECURE'    => getenv('SMTP_SECURE') ?: 'tls', // 'tls', 'ssl', or 'none'
    'MAIL_FROM'      => getenv('MAIL_FROM') ?: '',
    'MAIL_FROM_NAME' => getenv('MAIL_FROM_NAME') ?: 'BioPulse',

    // Optional Privacy-Friendly Analytics (Plausible / Umami) — leave blank to keep local DB counts only
    'ANALYTICS_PROVIDER'   => getenv('ANALYTICS_PROVIDER') ?: '',   // 'plausible' or 'umami'
    'ANALYTICS_SCRIPT_URL' => getenv('ANALYTICS_SCRIPT_URL') ?: '',
    'ANALYTICS_DOMAIN'     => getenv('ANALYTICS_DOMAIN') ?: '',
    'ANALYTICS_WEBSITE_ID' => getenv('ANALYTICS_WEBSITE_ID') ?: '',

    // Optional Error Tracking (Sentry DSN) — leave blank to use scrubbed server error_log only
    'SENTRY_DSN' => getenv('SENTRY_DSN') ?: '',
];
