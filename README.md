# BioPulse — Health & Wellness Platform

Production-ready health and wellness companion built with **PHP, MySQL, HTML, CSS, JavaScript, Chart.js, and Google Gemini API**.

> **Disclaimer:** BioPulse provides informational wellness estimates only and is not a medical diagnostic tool. Adult BMI ranges do not apply to children and adolescents under 18. Sample meal plans are not medical prescriptions.

---

## Final Feature Scope
- **User Authentication (`login.php`, `logout.php`):** Registration, login, logout, `password_hash`/`password_verify`, hardened PHP sessions (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), CSRF tokens, user-specific data isolation.
- **Personal Health Dashboard (`dashboard.php`):** Current BMI overview, latest weight, BMR & TDEE summaries, recent assessment history, interactive Chart.js weight & BMI trends, quick navigation.
- **5 Health Calculators (`calculators.php`, `api/calculate.php`):**
  1. BMI Calculator (age-aware — adult cutoffs NOT applied under 18)
  2. BMR Calculator (Mifflin-St Jeor equation)
  3. TDEE Calculator (activity-multiplier based)
  4. Waist-to-Hip Ratio Calculator (WHO adult screening bands)
  5. Healthy Weight Reference Calculator (adult BMI 18.5–24.9)
- **Health History & Progress Tracker (`progress.php`, `api/records.php`):** Persistent MySQL assessments, first-to-latest weight & BMI comparisons, Chart.js trend visualizations, individual record deletion with confirmation.
- **Gemini AI Meal Planner (`meal-planner.php`, `api/meal_plan.php`):** Primary AI feature. Generates structured 7-day sample meal plans (Breakfast, Lunch, Evening Snack, Dinner, approx nutrition, practical alternatives) based on goal, diet, cuisine (Indian/international/mixed), allergies, and budget. Enforces safety calorie-deficit gating for minors, pregnancy/postpartum, and medical flags. Saved plan history + view/delete.
- **Downloadable PDF Health Reports (`reports.php`, `api/report_pdf.php`):** Zero-dependency pure-PHP A4 PDF 1.4 reports in Metric (`kg/cm`) or Imperial (`lb/ft-in`) including user details, assessment date, BMI/BMR/TDEE/WHR, historical progress summary, general wellness suggestions, and disclaimers.
- **Profile & Settings (`profile.php`):** Edit personal details, secure password change, light/dark theme toggle, metric/imperial unit preferences, safety context flags.

---

## Tech Stack
- Backend: PHP 8.0+ (`mysqli`, `curl`)
- Database: MySQL / MariaDB 10.4+ (XAMPP compatible)
- Frontend: HTML5, CSS3, vanilla JavaScript
- Charts: Chart.js 4.x (CDN)
- AI: Google Gemini API (server-side only via `includes/gemini.php`)
- PDF: Pure-PHP PDF 1.4 builder (`includes/pdf_generator.php`)

---

## Local Installation & Setup
1. **Start MySQL / MariaDB** (e.g., via XAMPP Control Panel).
2. **Import Database Migration** (non-destructive; preserves existing `users` and `bmi_records` rows):
   - phpMyAdmin → Import → `database/migration_biopulse.sql`
   - Or CLI: `mysql -u root < database/migration_biopulse.sql`
3. **Configure Environment (`config/env.php`)**:
   - Copy `config/env.example.php` to `config/env.php`.
   - Set `AI_API_KEY` (Google AI Studio / Gemini API key) and `AI_API_URL`.
   - Keep `CURL_SSL_VERIFY => true` in production (set `false` only if local PHP lacks CA certs).
   - Never commit `config/env.php` (ignored in `.gitignore`).
4. **Run Locally**:
   - Via XAMPP Apache: place folder in `htdocs/` and visit `http://localhost/BioPulse/`.
   - Or PHP built-in server:
     ```bash
     DB_HOST=127.0.0.1 DB_PORT=3306 /Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8000
     ```
     Visit `http://127.0.0.1:8000`.

---

## Security Practices
- Prepared SQL statements everywhere (`mysqli`)
- Password hashing (`PASSWORD_DEFAULT`) & secure password change flow
- CSRF tokens validated on all POST/DELETE actions
- Session regeneration on login + `HttpOnly` / `SameSite=Lax` cookies
- Strict XSS escaping (`bp_e()`) and security headers
- Server-side Gemini API key storage + per-user rate limiting (`api_rate_limits`)
