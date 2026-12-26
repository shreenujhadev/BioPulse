<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$loggedIn = !empty($_SESSION['user_id']);
$navAct = '<a href="' . ($loggedIn ? 'dashboard.php' : 'login.php') . '" class="btn btn-secondary btn-sm">' . ($loggedIn ? 'Dashboard' : 'Sign In') . '</a>';
bp_render_public_start('Health Disclaimer', $navAct, '', ['gsap' => true]);
?>
    <main class="legal-doc">
        <div class="panel">
            <h1>Health Disclaimer</h1>
            <p class="tiny muted mb-3">Last updated: <?= bp_e(date('F j, Y')) ?></p>

            <div class="alert alert-warning mb-3">
                <strong>Not Medical Advice:</strong> BioPulse is an informational health and wellness platform. It is not a substitute for professional medical advice, diagnosis, or treatment.
            </div>

            <h2>Calculator Limitations</h2>
            <ul>
                <li><strong>BMI &amp; Healthy Weight Range:</strong> BMI is a general population screening ratio—it does not distinguish muscle mass from body fat, bone density, or fluid retention.</li>
                <li><strong>Under Age 18:</strong> Adult BMI classifications (18.5–24.9), adult healthy weight ranges, and adult WHR risk bands do <strong>not</strong> apply to children and adolescents under 18. Consult a pediatrician for age- and sex-specific growth percentiles.</li>
                <li><strong>BMR &amp; TDEE:</strong> Energy estimates use the Mifflin-St Jeor equation and general activity multipliers. Actual metabolism varies by body composition, genetics, sleep, medications, and health conditions.</li>
                <li><strong>Waist-to-Hip Ratio (WHR):</strong> Screening cutoffs apply to adults only and should be interpreted alongside clinical markers by a qualified professional.</li>
            </ul>

            <h2>AI Meal Planner Disclaimer</h2>
            <p>Meal plans generated through the Google Gemini API are sample educational suggestions—not medical nutrition therapy or prescriptions. Calories and macronutrients are approximations. If you have food allergies, intolerances, eating disorders, diabetes, kidney disease, cardiovascular conditions, or other medical needs, consult a registered dietitian or physician before following any meal plan.</p>

            <h2>Pregnancy &amp; Postpartum</h2>
            <p>Adult BMI ranges and calorie-deficit targets are not appropriate during pregnancy or postpartum recovery. BioPulse automatically blocks weight-loss calorie-deficit suggestions when pregnancy/postpartum, youth (&lt;18), or medical flags are enabled in your profile.</p>

            <h2>Emergencies</h2>
            <p>Never disregard professional medical advice or delay seeking emergency care because of information displayed in BioPulse. If you think you may have a medical emergency, contact your local emergency services immediately.</p>
        </div>
        <div class="legal-inline-links mt-3">
            <a href="privacy.php">Privacy Policy</a><span>&middot;</span>
            <a href="terms.php">Terms of Service</a><span>&middot;</span>
            <a href="disclaimer.php">Health Disclaimer</a>
        </div>
    </main>
<?php bp_render_public_end(); ?>
