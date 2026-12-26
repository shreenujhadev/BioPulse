<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$loggedIn = !empty($_SESSION['user_id']);
$navAct = '<a href="' . ($loggedIn ? 'dashboard.php' : 'login.php') . '" class="btn btn-secondary btn-sm">' . ($loggedIn ? 'Dashboard' : 'Sign In') . '</a>';
bp_render_public_start('Terms of Service', $navAct, '', ['gsap' => true]);
?>
    <main class="legal-doc">
        <div class="panel">
            <h1>Terms of Service</h1>
            <p class="tiny muted mb-3">Last updated: <?= bp_e(date('F j, Y')) ?> &middot; [OWNER TO CONFIRM: Legal entity name &amp; governing law]</p>

            <h2>1. Acceptance of Terms</h2>
            <p>By creating an account or using BioPulse, you agree to these Terms of Service, our <a href="privacy.php">Privacy Policy</a>, and our <a href="disclaimer.php">Health Disclaimer</a>.</p>

            <h2>2. Informational Wellness Service Only</h2>
            <p>BioPulse provides general wellness estimates (BMI, BMR, TDEE, WHR, healthy adult weight reference ranges, downloadable PDF summaries, and AI-generated sample meal plans). It does <strong>not</strong> provide medical advice, clinical diagnosis, treatment, or prescription nutrition plans.</p>

            <h2>3. Accounts &amp; Security</h2>
            <ul>
                <li>You are responsible for keeping your password confidential and providing an accurate email address for account verification and password recovery.</li>
                <li>Automated abuse, brute-force attempts, scraping, or attempts to access another user's records are prohibited.</li>
                <li>We may enforce rate limits on logins, verification emails, password resets, and AI meal-plan generation to protect platform stability.</li>
            </ul>

            <h2>4. AI-Generated Meal Plans</h2>
            <p>Sample meal plans are generated using Google's Gemini API. Nutritional values and portion estimates are approximate and may contain errors or unsuitable ingredients for severe allergies. Always verify ingredients and consult a qualified healthcare professional or registered dietitian before making significant dietary changes.</p>

            <h2>5. Account Deletion &amp; Availability</h2>
            <p>You may permanently delete your account at any time in <strong>Profile &amp; Settings</strong>. BioPulse is provided on an "as is" and "as available" basis without warranties of uninterrupted availability or clinical accuracy.</p>

            <h2>6. Limitation of Liability</h2>
            <p>[OWNER TO CONFIRM: Standard jurisdiction-appropriate liability limitation clause reviewed by counsel.] To the maximum extent permitted by applicable law, BioPulse and its operator are not liable for decisions made solely on informational estimates or sample meal plans.</p>

            <h2>7. Contact</h2>
            <p>Questions about these terms: <strong>[OWNER TO CONFIRM: contact email address]</strong>.</p>
        </div>
        <div class="legal-inline-links mt-3">
            <a href="privacy.php">Privacy Policy</a><span>&middot;</span>
            <a href="terms.php">Terms of Service</a><span>&middot;</span>
            <a href="disclaimer.php">Health Disclaimer</a>
        </div>
    </main>
<?php bp_render_public_end(); ?>
