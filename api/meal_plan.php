<?php
// api/meal_plan.php — Goal-based Gemini AI 7-day sample meal planner

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/health.php';
require_once __DIR__ . '/../includes/gemini.php';

$userId = bp_require_auth_api($conn);

if (!bp_table_exists($conn, 'meal_plans')) {
    bp_json(['status' => 'error', 'message' => 'Meal plans table missing. Import database/migration_biopulse.sql first.'], 503);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare("SELECT id, title, goal, diet_preference, cuisine_preference, allergies, budget_preference, daily_calories_target, safety_note, plan_json, created_at FROM meal_plans WHERE user_id = ? ORDER BY created_at DESC LIMIT 15");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $plans = [];
    while ($r = $res->fetch_assoc()) {
        $r['plan'] = json_decode($r['plan_json'], true);
        unset($r['plan_json']);
        $plans[] = $r;
    }
    $stmt->close();
    bp_json(['status' => 'success', 'plans' => $plans]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf()) {
        bp_json(['status' => 'error', 'message' => 'Invalid security token.'], 403);
    }
    $body = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    if (($body['action'] ?? '') === 'delete') {
        $id = (int)($body['id'] ?? 0);
        $del = $conn->prepare("DELETE FROM meal_plans WHERE id = ? AND user_id = ?");
        $del->bind_param('ii', $id, $userId);
        $del->execute();
        $ok = $del->affected_rows > 0;
        $del->close();
        if ($ok) bp_track_event($conn, 'meal_plan_deleted');
        bp_json($ok ? ['status' => 'success', 'message' => 'Meal plan deleted.'] : ['status' => 'error', 'message' => 'Plan not found.'], $ok ? 200 : 404);
    }

    if (!bp_check_rate_limit($conn, $userId, 'meal_plan')) {
        bp_json(['status' => 'error', 'message' => 'AI request limit reached. Please wait a few minutes and try again.'], 429);
    }

    $goal      = in_array($body['goal'] ?? '', ['loss', 'maintenance', 'gain'], true) ? $body['goal'] : 'maintenance';
    $diet      = in_array($body['diet_preference'] ?? '', ['vegetarian', 'non_vegetarian', 'vegan'], true) ? $body['diet_preference'] : 'vegetarian';
    $cuisine   = in_array($body['cuisine_preference'] ?? '', ['indian', 'international', 'mixed'], true) ? $body['cuisine_preference'] : 'indian';
    $budget    = in_array($body['budget_preference'] ?? '', ['budget', 'moderate', 'flexible'], true) ? $body['budget_preference'] : 'budget';
    $allergies = trim(substr((string)($body['allergies'] ?? ''), 0, 280));

    $user = bp_current_user($conn, $userId);
    $safety = bp_safety_profile(
        $user['age'] !== null ? (int)$user['age'] : null,
        !empty($user['is_pregnant_or_postpartum']),
        !empty($user['medical_notes_flag'])
    );

    $safetyNote = null;
    if ($goal === 'loss' && $safety['restrict_deficit']) {
        $goal = 'maintenance';
        $safetyNote = 'Adjusted to balanced maintenance nourishment because your profile indicates age under 18, pregnancy/postpartum, or medical considerations.';
    }

    $latest = bp_latest_assessment($conn, $userId);
    $targetCalories = null;
    if (!empty($latest['tdee_kcal'])) {
        $targetCalories = bp_meal_target_calories((float)$latest['tdee_kcal'], $goal, !$safety['restrict_deficit']);
    }

    $res = bp_gemini_meal_plan([
        'goal'               => $goal,
        'diet_preference'    => $diet,
        'cuisine_preference' => $cuisine,
        'budget_preference'  => $budget,
        'allergies'          => $allergies,
        'target_calories'    => $targetCalories,
        'restrict_deficit'   => $safety['restrict_deficit'],
    ]);

    if (!$res['ok']) {
        bp_json(['status' => 'error', 'message' => $res['error']], 502);
    }

    $plan = $res['plan'];
    $title = trim(substr((string)($plan['title'] ?? '7-Day BioPulse Sample Meal Plan'), 0, 118));
    $planJson = json_encode($plan, JSON_UNESCAPED_UNICODE);

    $stmt = $conn->prepare(
        "INSERT INTO meal_plans (user_id, title, goal, diet_preference, cuisine_preference, allergies, budget_preference, daily_calories_target, safety_note, plan_json)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'issssssiss',
        $userId,
        $title,
        $goal,
        $diet,
        $cuisine,
        $allergies,
        $budget,
        $targetCalories,
        $safetyNote,
        $planJson
    );
    $stmt->execute();
    $planId = (int)$stmt->insert_id;
    $stmt->close();

    bp_track_event($conn, 'meal_plan_generated', [
        'goal'    => $goal,
        'diet'    => $diet,
        'cuisine' => $cuisine,
    ]);

    bp_json([
        'status' => 'success',
        'plan' => [
            'id'                    => $planId,
            'title'                 => $title,
            'goal'                  => $goal,
            'diet_preference'       => $diet,
            'cuisine_preference'    => $cuisine,
            'allergies'             => $allergies,
            'budget_preference'     => $budget,
            'daily_calories_target' => $targetCalories,
            'safety_note'           => $safetyNote,
            'plan'                  => $plan,
            'created_at'            => date('Y-m-d H:i:s'),
        ],
    ]);
}

bp_json(['status' => 'error', 'message' => 'Method not allowed.'], 405);
