<?php
// config/env.example.php
// Copy this file to config/env.php and fill in your credentials.
// NEVER commit config/env.php to version control.
return [
    // Google Gemini API (used by AI Meal Planner)
    'AI_API_KEY' => getenv('GEMINI_API_KEY') ?: 'YOUR_GEMINI_API_KEY_HERE',
    'AI_API_URL' => getenv('GEMINI_API_URL') ?: 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=',

    // SSL verification for cURL (keep true in production; set false only if local XAMPP lacks CA certs)
    'CURL_SSL_VERIFY' => true,

    // Database (optional overrides; defaults match XAMPP local setup)
    'DB_HOST' => getenv('DB_HOST') ?: 'localhost',
    'DB_PORT' => (int)(getenv('DB_PORT') ?: 3306),
    'DB_NAME' => getenv('DB_NAME') ?: 'biopulse',
    'DB_USER' => getenv('DB_USER') ?: 'root',
    'DB_PASS' => getenv('DB_PASS') ?: '',

    // Application settings
    'APP_NAME'      => 'BioPulse',
    'APP_ENV'       => 'local',
    'AI_RATE_LIMIT' => 15, // max AI meal plan requests per user per 10 minutes
];
