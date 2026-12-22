<?php
// includes/gemini.php — Backend-only Google Gemini API client for BioPulse AI Meal Planner

require_once __DIR__ . '/bootstrap.php';

function bp_gemini_request(string $prompt, ?string $systemInstruction = null, bool $expectJson = false, float $temperature = 0.5): array {
    $env = bp_env();
    $apiKey = trim((string)($env['AI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?: ''));
    $apiUrl = trim((string)($env['AI_API_URL'] ?? getenv('GEMINI_API_URL') ?: 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='));

    if ($apiKey === '' || strpos($apiKey, 'YOUR_') === 0) {
        return [
            'ok' => false,
            'error' => 'Gemini API key is not configured. Update config/env.php with a valid key.',
        ];
    }

    $url = $apiUrl . urlencode($apiKey);
    $payload = [
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => $prompt]]],
        ],
        'generationConfig' => [
            'temperature' => $temperature,
            'maxOutputTokens' => $expectJson ? 8192 : 900,
        ],
    ];
    if ($expectJson) {
        $payload['generationConfig']['responseMimeType'] = 'application/json';
    }
    if ($systemInstruction !== null && $systemInstruction !== '') {
        $payload['systemInstruction'] = [
            'parts' => [['text' => $systemInstruction]],
        ];
    }

    $verifySsl = array_key_exists('CURL_SSL_VERIFY', $env) ? (bool)$env['CURL_SSL_VERIFY'] : true;

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT        => 75,
        CURLOPT_SSL_VERIFYPEER => $verifySsl,
        CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
    ]);

    $response = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErr) {
        error_log('BioPulse Gemini cURL error: ' . $curlErr);
        return ['ok' => false, 'error' => 'Unable to reach Gemini AI right now. Please try again shortly.'];
    }

    $data = json_decode((string)$response, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'AI service returned an unreadable response.'];
    }

    if (isset($data['error']['message'])) {
        error_log('BioPulse Gemini API error (' . $httpCode . '): ' . $data['error']['message']);
        return ['ok' => false, 'error' => 'AI service temporarily unavailable (HTTP ' . $httpCode . '). Please try again later.'];
    }

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!is_string($text) || trim($text) === '') {
        return ['ok' => false, 'error' => 'AI service returned an empty response.'];
    }

    $text = trim($text);
    if ($expectJson) {
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
        $decoded = json_decode($cleaned, true);
        if (!is_array($decoded)) {
            error_log('BioPulse Gemini JSON parse error: ' . json_last_error_msg());
            return ['ok' => false, 'error' => 'AI returned malformed meal plan data. Please click Generate again.'];
        }
        return ['ok' => true, 'json' => $decoded, 'text' => $cleaned];
    }

    return ['ok' => true, 'text' => $text];
}

function bp_validate_meal_plan(array $plan): bool {
    if (empty($plan['days']) || !is_array($plan['days']) || count($plan['days']) !== 7) {
        return false;
    }
    $slots = ['breakfast', 'lunch', 'snack', 'dinner'];
    foreach ($plan['days'] as $day) {
        if (!is_array($day)) return false;
        foreach ($slots as $slot) {
            if (empty($day[$slot]['name']) || !is_string($day[$slot]['name'])) {
                return false;
            }
        }
    }
    return true;
}

function bp_gemini_meal_plan(array $prefs): array {
    $goalLabel = match ($prefs['goal']) {
        'loss' => !empty($prefs['restrict_deficit'])
            ? 'weight maintenance and balanced nourishment (NO calorie deficit)'
            : 'gradual, sustainable weight management',
        'gain' => 'healthy weight / muscle gain support',
        default => 'weight maintenance & balanced energy',
    };
    $calorieLine = !empty($prefs['target_calories'])
        ? "Approximate daily energy reference: ~{$prefs['target_calories']} kcal (estimate only)."
        : 'Use balanced, moderate portions suitable for an average adult.';
    $allergyLine = !empty($prefs['allergies']) ? "Strictly avoid: {$prefs['allergies']}." : 'No specific allergies listed.';

    $prompt = "Create a structured 7-day sample meal plan as JSON. "
        . "Goal: {$goalLabel}. Diet: {$prefs['diet_preference']}. Cuisine: {$prefs['cuisine_preference']}. "
        . "Budget: {$prefs['budget_preference']}. {$allergyLine} {$calorieLine} "
        . "Prioritize affordable, practical everyday Indian home food options when cuisine is indian or mixed (e.g., dal, roti, poha, idli, upma, paneer/tofu, curd, chana, sprouts, seasonal vegetables; eggs/chicken if non_vegetarian). "
        . "Do not prescribe medical diets, crash deficits, or claim guaranteed results. "
        . "Keep descriptions concise and practical.\n\n"
        . "Return ONLY valid JSON matching this exact structure (days array MUST have exactly 7 entries, Day 1 through Day 7):\n"
        . '{"title":"string","summary":"string","daily_tips":["string"],"days":[{"day":"Day 1","approx_calories":1850,"breakfast":{"name":"string","portion":"string","nutrition":"approx kcal, protein, carbs, fat"},"lunch":{"name":"string","portion":"string","nutrition":"approx kcal, protein, carbs, fat"},"snack":{"name":"string","portion":"string","nutrition":"approx kcal, protein, carbs, fat"},"dinner":{"name":"string","portion":"string","nutrition":"approx kcal, protein, carbs, fat"},"alternatives":"string"}]}';

    $res = bp_gemini_request(
        $prompt,
        'You are BioPulse AI meal planner. Output strictly valid JSON matching the requested schema. Sample plans are general wellness guidance only, never medical prescriptions.',
        true,
        0.4
    );
    if (!$res['ok']) {
        return $res;
    }

    if (!bp_validate_meal_plan($res['json'])) {
        return ['ok' => false, 'error' => 'Generated meal plan was incomplete (expected 7 full days). Please try generating again.'];
    }
    return ['ok' => true, 'plan' => $res['json']];
}
