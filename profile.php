<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/health.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/layout.php';

bp_require_auth_page($conn);
$userId = (int)$_SESSION['user_id'];
$user = bp_current_user($conn, $userId);

$msg = '';
$msgType = 'success';
$fieldErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bp_verify_csrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid security token. Please refresh and try again.';
        $msgType = 'error';
    } else {
        $formType = $_POST['form_type'] ?? 'profile';

        if ($formType === 'preferences') {
            $theme = in_array($_POST['preferred_theme'] ?? '', ['dark', 'light'], true) ? $_POST['preferred_theme'] : 'dark';
            $units = in_array($_POST['preferred_units'] ?? '', ['metric', 'imperial'], true) ? $_POST['preferred_units'] : 'metric';
            $st = @$conn->prepare("UPDATE users SET preferred_theme = ?, preferred_units = ? WHERE id = ?");
            if ($st) {
                $st->bind_param('ssi', $theme, $units, $userId);
                $st->execute();
                $st->close();
            }
            $_SESSION['preferred_theme'] = $theme;
            $_SESSION['preferred_units'] = $units;
            $user = bp_current_user($conn, $userId);
            $msg = 'Appearance and measurement preferences saved.';
        } elseif ($formType === 'password') {
            $current = (string)($_POST['current_password'] ?? '');
            $newPw   = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');

            $pwErr = bp_validate_password($newPw);
            if ($current === '') {
                $fieldErrors['current_password'] = 'Please enter your current password.';
            }
            if ($pwErr !== null) {
                $fieldErrors['new_password'] = $pwErr;
            }
            if ($newPw !== $confirm) {
                $fieldErrors['confirm_password'] = 'New passwords do not match.';
            }

            if (empty($fieldErrors)) {
                $st = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
                $st->bind_param('i', $userId);
                $st->execute();
                $hash = $st->get_result()->fetch_assoc()['password'] ?? '';
                $st->close();

                if (!password_verify($current, $hash)) {
                    $fieldErrors['current_password'] = 'Current password is incorrect.';
                    $msg = 'Could not update password.';
                    $msgType = 'error';
                } elseif (password_verify($newPw, $hash)) {
                    $fieldErrors['new_password'] = 'Please choose a password different from your current one.';
                    $msg = 'Could not update password.';
                    $msgType = 'error';
                } else {
                    $newHash = password_hash($newPw, PASSWORD_DEFAULT);
                    $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $up->bind_param('si', $newHash, $userId);
                    $up->execute();
                    $up->close();

                    session_regenerate_id(true);
                    bp_audit_log($conn, $userId, 'password_changed');
                    bp_track_event($conn, 'password_changed');
                    $msg = 'Password updated successfully.';
                }
            } else {
                $msg = 'Please fix the password fields below.';
                $msgType = 'error';
            }
        } elseif ($formType === 'delete_account') {
            $delPassword = (string)($_POST['delete_password'] ?? '');
            $delConfirm  = trim((string)($_POST['delete_confirm'] ?? ''));
            $delAck      = !empty($_POST['delete_ack']);

            if ($delConfirm !== 'DELETE') {
                $fieldErrors['delete_confirm'] = 'Please type DELETE in capital letters to confirm.';
            }
            if (!$delAck) {
                $fieldErrors['delete_ack'] = 'Please check the box confirming permanent deletion.';
            }
            if ($delPassword === '') {
                $fieldErrors['delete_password'] = 'Please enter your current password to confirm.';
            }

            if (empty($fieldErrors)) {
                $st = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
                $st->bind_param('i', $userId);
                $st->execute();
                $hash = $st->get_result()->fetch_assoc()['password'] ?? '';
                $st->close();

                if (!password_verify($delPassword, $hash)) {
                    $fieldErrors['delete_password'] = 'Incorrect password. Account was not deleted.';
                    $msg = 'Reauthentication failed. Your account was not deleted.';
                    $msgType = 'error';
                } else {
                    $conn->begin_transaction();
                    try {
                        $del = $conn->prepare("DELETE FROM users WHERE id = ?");
                        $del->bind_param('i', $userId);
                        $del->execute();
                        $deletedRows = $del->affected_rows;
                        $del->close();

                        if ($deletedRows !== 1) {
                            throw new RuntimeException('Account deletion failed.');
                        }

                        bp_audit_log($conn, null, 'account_deleted');
                        bp_track_event($conn, 'account_deleted');
                        $conn->commit();

                        bp_destroy_session();
                        header('Location: login.php?deleted=1');
                        exit;
                    } catch (Throwable $e) {
                        $conn->rollback();
                        error_log('BioPulse account deletion failed: ' . bp_scrub_sensitive($e->getMessage()));
                        $msg = 'Could not delete your account right now. Please try again.';
                        $msgType = 'error';
                    }
                }
            } else {
                $msg = 'Account deletion requires confirmation and your current password.';
                $msgType = 'error';
            }
        } else {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));
            $ageRaw   = trim((string)($_POST['age'] ?? ''));
            $age      = ($ageRaw === '') ? null : (int)$ageRaw;
            $sex      = in_array($_POST['sex'] ?? '', ['male', 'female', 'other'], true) ? $_POST['sex'] : null;
            $activity = array_key_exists($_POST['activity_level'] ?? '', BP_ACTIVITY_MULTIPLIERS) ? $_POST['activity_level'] : 'moderate';
            $isPreg   = !empty($_POST['is_pregnant_or_postpartum']) ? 1 : 0;
            $medFlag  = !empty($_POST['medical_notes_flag']) ? 1 : 0;

            if (strlen($fullName) > 100) {
                $fieldErrors['full_name'] = 'Full name must be 100 characters or fewer.';
            }
            if ($email !== '' && (strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                $fieldErrors['email'] = 'Please enter a valid email address.';
            }
            if ($age !== null && ($age < 5 || $age > 110)) {
                $fieldErrors['age'] = 'Age must be between 5 and 110 years.';
            }

            if (empty($fieldErrors)) {
                $emailVal = $email !== '' ? $email : null;
                $nameVal  = $fullName !== '' ? $fullName : null;
                $emailChanged = ($emailVal !== ($user['email'] !== null ? strtolower($user['email']) : null));

                if ($emailChanged && bp_user_exists_in_db($conn, $userId)) {
                    $st = @$conn->prepare(
                        "UPDATE users SET full_name=?, email=?, email_verified_at=NULL, age=?, sex=?, activity_level=?, is_pregnant_or_postpartum=?, medical_notes_flag=? WHERE id=?"
                    );
                } else {
                    $st = @$conn->prepare(
                        "UPDATE users SET full_name=?, email=?, age=?, sex=?, activity_level=?, is_pregnant_or_postpartum=?, medical_notes_flag=? WHERE id=?"
                    );
                }
                if ($st) {
                    $st->bind_param('ssisssii', $nameVal, $emailVal, $age, $sex, $activity, $isPreg, $medFlag, $userId);
                    if ($st->execute()) {
                        $msg = 'Profile details saved.';
                        if ($emailChanged && $emailVal !== null) {
                            $token = bp_create_auth_token($conn, $userId, 'email_verify', 1440);
                            if ($token !== null) {
                                $verifyUrl = bp_base_url() . '/verify-email.php?token=' . urlencode($token);
                                $tpl = bp_email_template(
                                    'Verify your new BioPulse email',
                                    'You updated your email address on BioPulse. Please confirm this new address.',
                                    'Verify Email Address',
                                    $verifyUrl,
                                    'This link expires in 24 hours and can only be used once.'
                                );
                                $mr = bp_send_mail($emailVal, 'Verify your new BioPulse email address', $tpl['html'], $tpl['text']);
                                if ($mr['ok']) {
                                    $msg = 'Profile saved! A verification link has been sent to your new email address.';
                                } else {
                                    $msg = 'Profile saved. Your new email is marked unverified until email delivery is completed.';
                                    $msgType = 'warning';
                                }
                            }
                        }
                    } else {
                        $msg = ($st->errno === 1062) ? 'That email is already used by another account.' : 'Could not save profile changes.';
                        $msgType = 'error';
                    }
                    $st->close();
                } else {
                    $msg = 'Could not update profile settings.';
                    $msgType = 'error';
                }
                $user = bp_current_user($conn, $userId);
            } else {
                $user['full_name'] = $fullName;
                $user['email'] = $email;
                $user['age'] = $ageRaw;
                $user['sex'] = $sex;
                $user['activity_level'] = $activity;
                $user['is_pregnant_or_postpartum'] = $isPreg;
                $user['medical_notes_flag'] = $medFlag;
                $msg = 'Please fix the highlighted fields below.';
                $msgType = 'error';
            }
        }
    }
}

$curTheme = in_array($user['preferred_theme'] ?? '', ['dark', 'light'], true) ? $user['preferred_theme'] : 'dark';
$curUnits = in_array($user['preferred_units'] ?? '', ['metric', 'imperial'], true) ? $user['preferred_units'] : 'metric';

bp_render_header('Settings', 'profile', [
    'user' => $user,
    'units' => $curUnits,
    'theme' => $curTheme,
]);
?>
<div class="page-header">
    <div>
        <h1>Profile &amp; Settings</h1>
        <p>Manage your personal details, appearance, measurement units, password, and account controls.</p>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= bp_e($msgType) ?>" role="<?= $msgType === 'error' ? 'alert' : 'status' ?>"><?= bp_e($msg) ?></div>
<?php endif; ?>

<div class="grid-asymmetric" id="settings">
    <div class="stack">
        <!-- Appearance Section -->
        <section class="panel" id="appearance">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Appearance</h2>
                    <p class="panel-sub mb-0">Choose your preferred colour theme. Saved to your account across sessions.</p>
                </div>
            </div>
            <div class="pref-grid" role="radiogroup" aria-label="Theme preference">
                <button type="button" class="pref-card <?= $curTheme === 'dark' ? 'selected' : '' ?>" data-pref-theme="dark" role="radio" aria-checked="<?= $curTheme === 'dark' ? 'true' : 'false' ?>">
                    <span class="theme-swatch swatch-dark" aria-hidden="true">
                        <span class="sw-bar"></span>
                        <span class="sw-dot"></span>
                    </span>
                    <span class="pref-card-body">
                        <strong>Dark Mode</strong>
                        <span>Default midnight charcoal palette</span>
                    </span>
                    <span class="pref-check" aria-hidden="true"></span>
                </button>
                <button type="button" class="pref-card <?= $curTheme === 'light' ? 'selected' : '' ?>" data-pref-theme="light" role="radio" aria-checked="<?= $curTheme === 'light' ? 'true' : 'false' ?>">
                    <span class="theme-swatch swatch-light" aria-hidden="true">
                        <span class="sw-bar"></span>
                        <span class="sw-dot"></span>
                    </span>
                    <span class="pref-card-body">
                        <strong>Light Mode</strong>
                        <span>Clean off-white daylight palette</span>
                    </span>
                    <span class="pref-check" aria-hidden="true"></span>
                </button>
            </div>
        </section>

        <!-- Measurement Preferences Section -->
        <section class="panel" id="measurements">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Measurement Preferences</h2>
                    <p class="panel-sub mb-0">Applies consistently across calculators, dashboard, history, and PDF reports. Stored historical records are never altered.</p>
                </div>
            </div>
            <div class="pref-grid" role="radiogroup" aria-label="Measurement unit preference">
                <button type="button" class="pref-card <?= $curUnits === 'metric' ? 'selected' : '' ?>" data-pref-units="metric" role="radio" aria-checked="<?= $curUnits === 'metric' ? 'true' : 'false' ?>">
                    <span class="unit-badge-preview" aria-hidden="true">kg / cm</span>
                    <span class="pref-card-body">
                        <strong>Metric System</strong>
                        <span>Kilograms (kg) &amp; centimeters (cm)</span>
                    </span>
                    <span class="pref-check" aria-hidden="true"></span>
                </button>
                <button type="button" class="pref-card <?= $curUnits === 'imperial' ? 'selected' : '' ?>" data-pref-units="imperial" role="radio" aria-checked="<?= $curUnits === 'imperial' ? 'true' : 'false' ?>">
                    <span class="unit-badge-preview" aria-hidden="true">lb / ft</span>
                    <span class="pref-card-body">
                        <strong>Imperial System</strong>
                        <span>Pounds (lb) &amp; feet / inches (ft/in)</span>
                    </span>
                    <span class="pref-check" aria-hidden="true"></span>
                </button>
            </div>
        </section>

        <!-- Personal Profile Section -->
        <form method="POST" action="profile.php#profile" class="panel" id="profile" data-loading-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
            <input type="hidden" name="form_type" value="profile">
            <h2 class="panel-title mb-2">Personal Information</h2>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="p-user">Username</label>
                    <input type="text" id="p-user" value="<?= bp_e($user['username']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p-name">Full Name</label>
                    <input type="text" id="p-name" name="full_name" value="<?= bp_e($user['full_name'] ?? '') ?>" maxlength="100" class="<?= isset($fieldErrors['full_name']) ? 'input-error' : '' ?>">
                    <?php if (isset($fieldErrors['full_name'])): ?><div class="field-error"><?= bp_e($fieldErrors['full_name']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:5px;">
                    <label class="form-label mb-0" for="p-email">Email Address</label>
                    <?php if (!empty($user['email'])): ?>
                        <?php if (!empty($user['email_verified_at'])): ?>
                            <span class="badge badge-normal">Verified</span>
                        <?php else: ?>
                            <a href="verify-email.php?pending=1" class="badge badge-over">Unverified — Verify</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <input type="email" id="p-email" name="email" value="<?= bp_e($user['email'] ?? '') ?>" maxlength="160" class="<?= isset($fieldErrors['email']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['email'])): ?><div class="field-error"><?= bp_e($fieldErrors['email']) ?></div><?php endif; ?>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="p-age">Age (years)</label>
                    <input type="number" id="p-age" name="age" min="5" max="110" value="<?= bp_e($user['age'] ?? '') ?>" class="<?= isset($fieldErrors['age']) ? 'input-error' : '' ?>">
                    <?php if (isset($fieldErrors['age'])): ?><div class="field-error"><?= bp_e($fieldErrors['age']) ?></div><?php endif; ?>
                </div>
                <div class="form-group">
                    <label class="form-label" for="p-sex">Sex (for BMR / WHR)</label>
                    <select id="p-sex" name="sex">
                        <option value="">Not specified</option>
                        <option value="male" <?= ($user['sex'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= ($user['sex'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="other" <?= ($user['sex'] ?? '') === 'other' ? 'selected' : '' ?>>Other / Prefer not to say</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="p-activity">Default Activity Level</label>
                <select id="p-activity" name="activity_level">
                    <?php foreach (BP_ACTIVITY_MULTIPLIERS as $k => $info): ?>
                    <option value="<?= bp_e($k) ?>" <?= ($user['activity_level'] ?? 'moderate') === $k ? 'selected' : '' ?>><?= bp_e($info['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <h3 class="panel-title mt-3 mb-1">Safety Context</h3>
            <p class="tiny muted mb-1">Prevents inappropriate calorie-deficit suggestions in the AI Meal Planner.</p>
            <div class="stack" style="gap:8px;">
                <label class="checkbox-row">
                    <input type="checkbox" name="is_pregnant_or_postpartum" value="1" <?= !empty($user['is_pregnant_or_postpartum']) ? 'checked' : '' ?>>
                    <span>I am currently pregnant or postpartum.</span>
                </label>
                <label class="checkbox-row">
                    <input type="checkbox" name="medical_notes_flag" value="1" <?= !empty($user['medical_notes_flag']) ? 'checked' : '' ?>>
                    <span>I have a medical condition or dietary restriction requiring professional guidance.</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary mt-3" data-loading-text="Saving...">Save Profile</button>
        </form>
    </div>

    <div class="stack">
        <!-- Password Section -->
        <form method="POST" action="profile.php#security" class="panel" id="security" data-loading-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
            <input type="hidden" name="form_type" value="password">
            <h2 class="panel-title mb-2">Change Password</h2>
            <div class="form-group">
                <label class="form-label" for="pw-cur">Current Password</label>
                <input type="password" id="pw-cur" name="current_password" required autocomplete="current-password" class="<?= isset($fieldErrors['current_password']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['current_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['current_password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="pw-new">New Password (8+ chars, A-Z, a-z, 0-9)</label>
                <input type="password" id="pw-new" name="new_password" minlength="8" maxlength="72" required autocomplete="new-password" class="<?= isset($fieldErrors['new_password']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['new_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['new_password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="pw-cnf">Confirm New Password</label>
                <input type="password" id="pw-cnf" name="confirm_password" minlength="8" maxlength="72" required autocomplete="new-password" class="<?= isset($fieldErrors['confirm_password']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['confirm_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['confirm_password']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-secondary btn-block" data-loading-text="Updating...">Update Password</button>
        </form>

        <!-- Account Exports & Danger Zone -->
        <div class="panel">
            <h2 class="panel-title mb-1">Data Export &amp; Session</h2>
            <p class="small muted mb-2">Download your health summary as a formatted PDF or sign out securely.</p>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="reports.php" class="btn btn-secondary btn-sm">My PDF Report</a>
                <a href="logout.php" class="btn btn-ghost btn-sm">Sign Out</a>
            </div>
        </div>

        <form method="POST" action="profile.php#danger" class="panel danger-panel" id="delete-account-form" data-loading-form novalidate>
            <input type="hidden" name="csrf_token" value="<?= bp_e(bp_csrf_token()) ?>">
            <input type="hidden" name="form_type" value="delete_account">
            <h2 class="panel-title" style="color:var(--danger);">Delete Account</h2>
            <p class="tiny muted mt-1 mb-2">Permanently deletes your account and all associated health assessments, BMI records, saved meal plans, and verification tokens. This cannot be undone.</p>
            <div class="form-group">
                <label class="form-label" for="del-pw">Confirm Current Password</label>
                <input type="password" id="del-pw" name="delete_password" required autocomplete="current-password" class="<?= isset($fieldErrors['delete_password']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['delete_password'])): ?><div class="field-error"><?= bp_e($fieldErrors['delete_password']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="del-cnf">Type <code>DELETE</code> to confirm</label>
                <input type="text" id="del-cnf" name="delete_confirm" placeholder="DELETE" autocomplete="off" required class="<?= isset($fieldErrors['delete_confirm']) ? 'input-error' : '' ?>">
                <?php if (isset($fieldErrors['delete_confirm'])): ?><div class="field-error"><?= bp_e($fieldErrors['delete_confirm']) ?></div><?php endif; ?>
            </div>
            <label class="checkbox-row mb-2">
                <input type="checkbox" name="delete_ack" value="1" required>
                <span class="tiny">I understand my account and personal health records will be permanently erased.</span>
            </label>
            <?php if (isset($fieldErrors['delete_ack'])): ?><div class="field-error mb-2"><?= bp_e($fieldErrors['delete_ack']) ?></div><?php endif; ?>
            <button type="submit" class="btn btn-danger btn-block" data-loading-text="Deleting account...">Permanently Delete Account</button>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const themeCards = document.querySelectorAll('[data-pref-theme]');
    themeCards.forEach(card => {
        card.addEventListener('click', async () => {
            const theme = card.getAttribute('data-pref-theme');
            window.BioPulse.setTheme(theme, true);
            themeCards.forEach(c => {
                const active = c === card;
                c.classList.toggle('selected', active);
                c.setAttribute('aria-checked', active ? 'true' : 'false');
            });
            const res = await window.BioPulse.postJson('api/preferences.php', { preferred_theme: theme });
            if (res.status === 'success') {
                window.BioPulse.toast(`Switched to ${theme === 'dark' ? 'Dark' : 'Light'} Mode.`, 'success');
            } else {
                window.BioPulse.toast(res.message || 'Could not save theme preference.', 'error');
            }
        });
    });

    const unitCards = document.querySelectorAll('[data-pref-units]');
    unitCards.forEach(card => {
        card.addEventListener('click', async () => {
            const units = card.getAttribute('data-pref-units');
            window.BioPulse.setUnits(units);
            unitCards.forEach(c => {
                const active = c === card;
                c.classList.toggle('selected', active);
                c.setAttribute('aria-checked', active ? 'true' : 'false');
            });
            const res = await window.BioPulse.postJson('api/preferences.php', { preferred_units: units });
            if (res.status === 'success') {
                window.BioPulse.toast(`Measurement units set to ${units === 'imperial' ? 'Imperial (lb / ft-in)' : 'Metric (kg / cm)'}.`, 'success');
            } else {
                window.BioPulse.toast(res.message || 'Could not save unit preference.', 'error');
            }
        });
    });

    document.getElementById('delete-account-form')?.addEventListener('submit', (e) => {
        if (!confirm('Are you completely sure? Your BioPulse account and all saved health records will be permanently deleted.')) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });
});
</script>
<?php bp_render_footer(); ?>
