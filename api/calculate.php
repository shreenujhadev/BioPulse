<?php
// api/calculate.php — Computes & stores BioPulse's 5 core calculators with strict validation

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/health.php';
require_once __DIR__ . '/../includes/security.php';

$userId = bp_require_auth_api($conn);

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

$user = bp_current_user($conn, $userId);
$errors = [];

$weightKg = isset($input['weight_kg']) ? (float)$input['weight_kg'] : (float)($input['weight'] ?? 0);
$heightCm = isset($input['height_cm']) ? (float)$input['height_cm'] : (float)($input['height'] ?? 0);

if (!is_finite($weightKg) || $weightKg < 20 || $weightKg > 300) {
    $errors['weight'] = 'Weight must be between 20 and 300 kg (44–660 lbs).';
}
if (!is_finite($heightCm) || $heightCm < 90 || $heightCm > 250) {
    $errors['height'] = 'Height must be between 90 and 250 cm (3–8 ft).';
}

$waistCm = isset($input['waist_cm']) && $input['waist_cm'] !== '' ? (float)$input['waist_cm'] : null;
$hipCm   = isset($input['hip_cm']) && $input['hip_cm'] !== '' ? (float)$input['hip_cm'] : null;
if (($waistCm !== null && $hipCm === null) || ($waistCm === null && $hipCm !== null)) {
    $errors['waist'] = 'Enter both waist and hip measurements for Waist-to-Hip Ratio, or leave both blank.';
} else {
    if ($waistCm !== null && (!is_finite($waistCm) || $waistCm < 35 || $waistCm > 220)) {
        $errors['waist'] = 'Waist measurement must be between 35 and 220 cm (14–87 in).';
    }
    if ($hipCm !== null && (!is_finite($hipCm) || $hipCm < 45 || $hipCm > 240)) {
        $errors['hip'] = 'Hip measurement must be between 45 and 240 cm (18–95 in).';
    }
}

$ageRaw = array_key_exists('age', $input) ? $input['age'] : ($user['age'] ?? null);
$age = ($ageRaw !== null && $ageRaw !== '') ? (int)$ageRaw : null;
if ($age !== null && ($age < 5 || $age > 110)) {
    $errors['age'] = 'Age must be between 5 and 110 years.';
}

$dateRaw = isset($input['recorded_date']) && trim((string)$input['recorded_date']) !== ''
    ? trim((string)$input['recorded_date'])
    : date('Y-m-d');
$dateCheck = bp_validate_date($dateRaw, '1900-01-01', false);
if (!$dateCheck['ok']) {
    $errors['recorded_date'] = $dateCheck['error'];
}
$recordedDate = $dateCheck['ok'] ? $dateCheck['date'] : date('Y-m-d');

if (!empty($errors)) {
    bp_json([
        'status'  => 'error',
        'message' => reset($errors),
        'errors'  => $errors,
    ], 422);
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
$metrics['recorded_date'] = $recordedDate;

$savedTo = null;
$savedId = null;
$note = $metrics['wellness_note'];

if (bp_table_exists($conn, 'health_assessments')) {
    $src = 'calculator';
    $stmt = @$conn->prepare(
        "INSERT INTO health_assessments
        (user_id, recorded_date, height_cm, weight_kg, age, sex, waist_cm, hip_cm, activity_level,
         bmi_score, bmi_category, bmr_kcal, tdee_kcal, whr_ratio, whr_risk,
         healthy_weight_min_kg, healthy_weight_max_kg, ai_suggestion, source)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param(
            'isddisddsdsdddsddss',
            $userId,
            $recordedDate,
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
    } else {
        // Fallback if recorded_date column isn't migrated yet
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
        }
    }

    if ($stmt && $stmt->execute()) {
        $savedId = (int)$stmt->insert_id;
        $savedTo = 'health_assessments';
        $stmt->close();
    } else {
        error_log('BioPulse assessment insert error: ' . ($stmt ? $stmt->error : $conn->error));
        if ($stmt) $stmt->close();
        bp_json(['status' => 'error', 'message' => 'Failed to save assessment record.'], 500);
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

$units = in_array($input['units'] ?? '', ['metric', 'imperial'], true) ? $input['units'] : ($user['preferred_units'] ?? 'metric');
bp_track_event($conn, 'assessment_saved', [
    'units'   => $units,
    'has_whr' => $metrics['whr_ratio'] !== null,
]);

bp_json([
    'status'    => 'success',
    'record_id' => $savedId,
    'saved_to'  => $savedTo,
    'bmi'       => $metrics['bmi_score'],
    'metrics'   => $metrics,
]);
