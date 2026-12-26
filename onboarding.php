<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);

// Never repeatedly show onboarding to users who already completed or skipped it
if (!empty($user['onboarding_completed_at']) && ($_GET['preview'] ?? '') !== '1') {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please try again.';
    } elseif (($_POST['action'] ?? '') === 'skip') {
        $st = $conn->prepare("UPDATE users SET onboarding_completed_at = NOW() WHERE id = ?");
        $st->bind_param('i', $userId);
        $st->execute();
        $st->close();
        bp_track_event($conn, 'onboarding_skipped');
        bp_flash_set('info', 'Onboarding skipped. You can complete your profile anytime in Profile & Settings.');
        header('Location: dashboard.php');
        exit;
    } else {
        $ageRaw = trim((string)($_POST['age'] ?? ''));
        $age = $ageRaw === '' ? null : (int)$ageRaw;
        $sex = in_array($_POST['sex'] ?? '', ['male', 'female', 'other'], true) ? $_POST['sex'] : null;
        $activity = array_key_exists($_POST['activity_level'] ?? '', BP_ACTIVITY_MULTIPLIERS) ? $_POST['activity_level'] : 'moderate';
        $units = in_array($_POST['preferred_units'] ?? '', ['metric', 'imperial'], true) ? $_POST['preferred_units'] : 'metric';
        $isPreg = !empty($_POST['is_pregnant_or_postpartum']) ? 1 : 0;
        $medFlag = !empty($_POST['medical_notes_flag']) ? 1 : 0;
        $next = ($_POST['next'] ?? 'calculator') === 'dashboard' ? 'dashboard.php' : 'calculators.php';

        if ($age !== null && ($age < 5 || $age > 110)) {
            $error = 'Age must be between 5 and 110 years.';
        } else {
            $st = $conn->prepare(
                "UPDATE users SET age=?, sex=?, activity_level=?, preferred_units=?, is_pregnant_or_postpartum=?, medical_notes_flag=?, onboarding_completed_at=NOW() WHERE id=?"
            );
            $st->bind_param('isssiii', $age, $sex, $activity, $units, $isPreg, $medFlag, $userId);
            $st->execute();
            $st->close();

            $_SESSION['preferred_units'] = $units;
            bp_track_event($conn, 'onboarding_completed', ['units' => $units]);
            bp_flash_set('success', 'Welcome to BioPulse! Your preferences are saved.');
            header('Location: ' . $next);
            exit;
        }
    }
}

$displayName = $user['full_name'] ?: $user['username'];
bp_render_header('Welcome to BioPulse', 'dashboard', ['units' => $user['preferred_units'] ?? 'metric', 'gsap' => true]);
?>
<div class="onboarding-wrap">
    <div class="panel mb-3">
        <span class="hero-kicker mb-1">Quick Setup (Optional)</span>
        <h1 style="font-size:1.65rem;">Welcome to BioPulse, <?= bp_e($displayName) ?>!</h1>
        <p class="muted mb-2">Here's what you can do inside your private wellness workspace:</p>
        <div class="grid-3 mb-2" style="gap:12px;">
            <div class="meal-item">
                <div class="meal-slot">Calculators</div>
                <strong>BMI, BMR, TDEE &amp; WHR</strong>
                <div class="tiny muted">Age-aware wellness estimates saved to your private history.</div>
            </div>
            <div class="meal-item">
                <div class="meal-slot">AI Meal Planner</div>
                <strong>7-Day Sample Plans</strong>
                <div class="tiny muted">Tailored to your diet, cuisine, budget, and allergy preferences.</div>
            </div>
            <div class="meal-item">
                <div class="meal-slot">Progress &amp; PDF</div>
                <strong>Charts &amp; Reports</strong>
                <div class="tiny muted">Track changes over time and export clean A4 PDF summaries.</div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= bp_e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="onboarding.php" class="panel" data-loading-form novalidate>
        <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
        <div class="panel-header">
            <h2 class="panel-title">Optional Profile Details</h2>
            <span class="tiny muted">Skip anything you prefer not to share</span>
        </div>
        <p class="tiny muted mb-2">Why we ask: Age and sex are used only for the Mifflin-St Jeor BMR equation and adult safety checks (so BioPulse never applies adult cutoffs to users under 18). Activity level and units personalize TDEE estimates and display formats.</p>

        <div class="form-row-3">
            <div class="form-group">
                <label class="form-label" for="ob-age">Age (optional)</label>
                <input type="number" id="ob-age" name="age" min="5" max="110" value="<?= bp_e($user['age'] ?? '') ?>" placeholder="5–110">
            </div>
            <div class="form-group">
                <label class="form-label" for="ob-sex">Sex (for BMR / WHR)</label>
                <select id="ob-sex" name="sex">
                    <option value="">Skip for now</option>
                    <option value="male" <?= ($user['sex'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($user['sex'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= ($user['sex'] ?? '') === 'other' ? 'selected' : '' ?>>Other / Midpoint</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ob-units">Preferred Units</label>
                <select id="ob-units" name="preferred_units">
                    <option value="metric" <?= ($user['preferred_units'] ?? 'metric') === 'metric' ? 'selected' : '' ?>>Metric (kg / cm)</option>
                    <option value="imperial" <?= ($user['preferred_units'] ?? '') === 'imperial' ? 'selected' : '' ?>>Imperial (lbs / ft-in)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="ob-activity">Typical Activity Level</label>
            <select id="ob-activity" name="activity_level">
                <?php foreach (BP_ACTIVITY_MULTIPLIERS as $k => $info): ?>
                <option value="<?= bp_e($k) ?>" <?= ($user['activity_level'] ?? 'moderate') === $k ? 'selected' : '' ?>><?= bp_e($info['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="stack mb-3" style="gap:8px;">
            <label class="checkbox-row">
                <input type="checkbox" name="is_pregnant_or_postpartum" value="1" <?= !empty($user['is_pregnant_or_postpartum']) ? 'checked' : '' ?>>
                <span>Currently pregnant or postpartum (disables calorie-deficit suggestions).</span>
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="medical_notes_flag" value="1" <?= !empty($user['medical_notes_flag']) ? 'checked' : '' ?>>
                <span>I have medical conditions requiring professional guidance (disables calorie-deficit suggestions).</span>
            </label>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <button type="submit" name="next" value="calculator" class="btn btn-primary" data-loading-text="Saving...">Save &amp; Run First Assessment</button>
            <button type="submit" name="next" value="dashboard" class="btn btn-secondary" data-loading-text="Saving...">Save &amp; Go to Dashboard</button>
            <button type="submit" name="action" value="skip" class="btn btn-ghost">Skip for Now</button>
        </div>
    </form>
</div>
<?php bp_render_footer(); ?>
