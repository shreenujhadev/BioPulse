<?php
// api/calculate.php — Computes & stores BioPulse's 5 core calculators
// (BMI, BMR, TDEE, Waist-to-Hip Ratio, Healthy Weight Reference Range)

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/health.php';

$userId = bp_require_auth_api();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bp_json(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
if (!bp_verify_csrf()) {
    bp_json(['status' => 'error', 'message' => 'Invalid security token. Please refresh the page.'], 403);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$userCheck = $conn->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
if ($userCheck) {
    $userCheck->bind_param('i', $userId);
    $userCheck->execute();
    $userExists = (bool)$userCheck->get_result()->fetch_assoc();
    $userCheck->close();
    if (!$userExists) {
        $_SESSION = [];
        session_destroy();
        bp_json([
            'status' => 'error',
            'message' => 'Your session refers to an account that does not exist in this database. Please sign out and register or log in again.'
        ], 401);
    }
}

$user = bp_current_user($conn, $userId);
$weightKg = (float)($input['weight_kg'] ?? $input['weight'] ?? 0);
$heightCm = (float)($input['height_cm'] ?? $input['height'] ?? 0);

if ($weightKg < 20 || $weightKg > 300 || $heightCm < 90 || $heightCm > 250) {
    bp_json([
        'status' => 'error',
        'message' => 'Please enter a realistic height (90–250 cm) and weight (20–300 kg).'
    ], 422);
}

$waistCm = isset($input['waist_cm']) && $input['waist_cm'] !== '' ? (float)$input['waist_cm'] : null;
$hipCm   = isset($input['hip_cm']) && $input['hip_cm'] !== '' ? (float)$input['hip_cm'] : null;
if (($waistCm !== null && $hipCm === null) || ($waistCm === null && $hipCm !== null)) {
    bp_json(['status' => 'error', 'message' => 'Enter both waist and hip measurements to calculate Waist-to-Hip Ratio, or leave both blank.'], 422);
}
if ($waistCm !== null && ($waistCm < 35 || $waistCm > 220)) {
    bp_json(['status' => 'error', 'message' => 'Waist measurement must be between 35 and 220 cm.'], 422);
}
if ($hipCm !== null && ($hipCm < 45 || $hipCm > 240)) {
    bp_json(['status' => 'error', 'message' => 'Hip measurement must be between 45 and 240 cm.'], 422);
}

$ageRaw = array_key_exists('age', $input) ? $input['age'] : ($user['age'] ?? null);
$age = ($ageRaw !== null && $ageRaw !== '') ? (int)$ageRaw : null;
if ($age !== null && ($age < 5 || $age > 110)) {
    bp_json(['status' => 'error', 'message' => 'Age must be between 5 and 110 years.'], 422);
}

$metrics = bp_compute_assessment([
    'weight_kg'      => $weightKg,
    'height_cm'      => $heightCm,
    'age'            => $age,
    'sex'            => !empty($input['sex']) ? $input['sex'] : ($user['sex'] ?? null),
    'waist_cm'       => $waistCm,
    'hip_cm'         => $hipCm,
    'activity_level' => $input['activity_level'] ?? $user['activity_level'] ?? 'moderate',
    'is_pregnant'    => !empty($input['is_pregnant']) || !empty($user['is_pregnant_or_postpartum']),
    'medical_flag'   => !empty($input['medical_flag']) || !empty($user['medical_notes_flag']),
]);

$savedTo = null;
$savedId = null;
$note = $metrics['wellness_note'];

if (bp_table_exists($conn, 'health_assessments')) {
    $src = 'calculator';
    $stmt = $conn->prepare(
        "INSERT INTO health_assessments
        (user_id, height_cm, weight_kg, age, sex, waist_cm, hip_cm, activity_level,
         bmi_score, bmi_category, bmr_kcal, tdee_kcal, whr_ratio, whr_risk,
         healthy_weight_min_kg, healthy_weight_max_kg, ai_suggestion, source)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param(
            'iddisddsdsdddsddss',
            $userId,
            $metrics['height_cm'],
            $metrics['weight_kg'],
            $metrics['age'],
            $metrics['sex'],
            $metrics['waist_cm'],
            $metrics['hip_cm'],
            $metrics['activity_level'],
            $metrics['bmi_score'],
            $metrics['bmi_category'],
            $metrics['bmr_kcal'],
            $metrics['tdee_kcal'],
            $metrics['whr_ratio'],
            $metrics['whr_risk'],
            $metrics['healthy_weight_min_kg'],
            $metrics['healthy_weight_max_kg'],
            $note,
            $src
        );
        if ($stmt->execute()) {
            $savedId = (int)$stmt->insert_id;
            $savedTo = 'health_assessments';
        } else {
            error_log('BioPulse assessment insert error: ' . $stmt->error);
            $stmt->close();
            bp_json(['status' => 'error', 'message' => 'Failed to save assessment record.'], 500);
        }
        $stmt->close();
    }
} elseif (bp_table_exists($conn, 'bmi_records')) {
    $stmt = $conn->prepare("INSERT INTO bmi_records (user_id, height_cm, weight_kg, bmi_score, ai_suggestion) VALUES (?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('iddds', $userId, $metrics['height_cm'], $metrics['weight_kg'], $metrics['bmi_score'], $note);
        if ($stmt->execute()) {
            $savedId = (int)$stmt->insert_id;
            $savedTo = 'bmi_records';
        }
        $stmt->close();
    }
}

bp_json([
    'status'    => 'success',
    'record_id' => $savedId,
    'saved_to'  => $savedTo,
    'bmi'       => $metrics['bmi_score'],
    'metrics'   => $metrics,
]);
