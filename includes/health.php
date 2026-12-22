<?php
// includes/health.php — Validated, unit-standardized health calculations & safety rules
// Scope: BMI, BMR (Mifflin-St Jeor), TDEE, Waist-to-Hip Ratio, Healthy Weight Reference Range

const BP_ACTIVITY_MULTIPLIERS = [
    'sedentary'   => ['factor' => 1.2,   'label' => 'Sedentary (little or no exercise)'],
    'light'       => ['factor' => 1.375, 'label' => 'Lightly active (1–3 days/week)'],
    'moderate'    => ['factor' => 1.55,  'label' => 'Moderately active (3–5 days/week)'],
    'active'      => ['factor' => 1.725, 'label' => 'Very active (6–7 days/week)'],
    'very_active' => ['factor' => 1.9,   'label' => 'Extra active (physical job / intense training)'],
];

function bp_activity_label(string $level): string {
    return BP_ACTIVITY_MULTIPLIERS[$level]['label'] ?? BP_ACTIVITY_MULTIPLIERS['moderate']['label'];
}

/**
 * BMI category with strict age awareness.
 * Adult WHO cutoffs are NOT applied to children/adolescents (<18).
 */
function bp_bmi_category(float $bmi, ?int $age = null): string {
    if ($age !== null && $age < 18) {
        return 'Youth (consult percentile chart)';
    }
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25.0) return 'Normal Weight';
    if ($bmi < 30.0) return 'Overweight';
    if ($bmi < 35.0) return 'Obesity Class I';
    if ($bmi < 40.0) return 'Obesity Class II';
    return 'Obesity Class III';
}

function bp_bmi_color_class(float $bmi, ?int $age = null): string {
    if ($age !== null && $age < 18) return 'info';
    if ($bmi < 18.5) return 'under';
    if ($bmi < 25.0) return 'normal';
    if ($bmi < 30.0) return 'over';
    return 'obese';
}

function bp_calculate_bmi(float $weightKg, float $heightCm): float {
    $h = $heightCm / 100.0;
    return round($weightKg / ($h * $h), 1);
}

/**
 * Mifflin-St Jeor BMR equation (validated standard for adults).
 * Returns kcal/day estimate, or null if age/sex unavailable.
 */
function bp_calculate_bmr(float $weightKg, float $heightCm, ?int $age, ?string $sex): ?float {
    if ($age === null || $age < 10 || $age > 110 || !in_array($sex, ['male', 'female', 'other'], true)) {
        return null;
    }
    $base = (10.0 * $weightKg) + (6.25 * $heightCm) - (5.0 * $age);
    if ($sex === 'male') {
        $bmr = $base + 5.0;
    } elseif ($sex === 'female') {
        $bmr = $base - 161.0;
    } else {
        $bmr = $base - 78.0; // midpoint when unspecified
    }
    return round(max(800.0, $bmr), 1);
}

function bp_calculate_tdee(?float $bmr, string $activityLevel): ?float {
    if ($bmr === null) {
        return null;
    }
    $factor = BP_ACTIVITY_MULTIPLIERS[$activityLevel]['factor'] ?? 1.55;
    return round($bmr * $factor, 1);
}

/**
 * Waist-to-Hip Ratio & WHO health risk screening band (for adults).
 */
function bp_calculate_whr(?float $waistCm, ?float $hipCm, ?string $sex, ?int $age = null): ?array {
    if (!$waistCm || !$hipCm || $waistCm <= 0 || $hipCm <= 0) {
        return null;
    }
    $ratio = round($waistCm / $hipCm, 2);
    if ($age !== null && $age < 18) {
        return ['ratio' => $ratio, 'risk' => 'Adult risk bands do not apply (<18)'];
    }
    if ($sex === 'female') {
        $risk = $ratio <= 0.80 ? 'Low Risk' : ($ratio <= 0.85 ? 'Moderate Risk' : 'High Risk');
    } elseif ($sex === 'male') {
        $risk = $ratio <= 0.90 ? 'Low Risk' : ($ratio <= 0.99 ? 'Moderate Risk' : 'High Risk');
    } else {
        $risk = $ratio <= 0.85 ? 'Low–Moderate' : 'Elevated (consult clinician)';
    }
    return ['ratio' => $ratio, 'risk' => $risk];
}

/**
 * Healthy adult weight reference range based on BMI 18.5 – 24.9.
 * Returns null for users under 18 because adult cutoffs do not apply.
 */
function bp_healthy_weight_range(float $heightCm, ?int $age = null): ?array {
    if ($age !== null && $age < 18) {
        return null;
    }
    $h2 = pow($heightCm / 100.0, 2);
    return [
        'min_kg' => round(18.5 * $h2, 1),
        'max_kg' => round(24.9 * $h2, 1),
    ];
}

/**
 * Compute full safety flags for disclaimers & meal-planner calorie-deficit gating.
 */
function bp_safety_profile(?int $age, bool $isPregnant = false, bool $medicalFlag = false): array {
    $isMinor = ($age !== null && $age < 18);
    $restrictDeficit = $isMinor || $isPregnant || $medicalFlag;
    $warnings = [];
    if ($isMinor) {
        $warnings[] = 'Adult BMI classifications, healthy weight ranges, and calorie-deficit targets do not apply to children and adolescents under 18. Consult a pediatrician or registered dietitian for age- and sex-specific growth percentiles.';
    }
    if ($isPregnant) {
        $warnings[] = 'Because pregnancy/postpartum is flagged, BioPulse will not suggest calorie deficits. Please follow guidance from your obstetric healthcare provider.';
    }
    if ($medicalFlag) {
        $warnings[] = 'You indicated relevant medical considerations. All metrics are general estimates only—consult your physician before changing diet or activity levels.';
    }
    return [
        'is_minor'         => $isMinor,
        'is_pregnant'      => $isPregnant,
        'medical_flag'     => $medicalFlag,
        'restrict_deficit' => $restrictDeficit,
        'warnings'         => $warnings,
    ];
}

/**
 * Evidence-based general wellness guidance (deterministic, non-diagnostic).
 */
function bp_general_wellness_note(float $bmi, ?int $age, ?array $whr, array $safety): string {
    if ($safety['is_minor']) {
        return 'Because adult BMI ranges do not apply under age 18, please review growth and nutrition with a pediatrician or registered dietitian. Focus on balanced whole foods, regular active play or sports, and consistent sleep.';
    }
    if ($safety['is_pregnant']) {
        return 'Focus on balanced, nutrient-dense meals and regular gentle movement as cleared by your obstetric provider. Adult BMI ranges are not suitable during pregnancy or postpartum recovery.';
    }
    $note = match (true) {
        $bmi < 18.5 => 'Your BMI estimate falls below the typical adult reference range (18.5–24.9). Prioritize nutrient-dense, regular meals and consider consulting a healthcare professional to rule out underlying factors.',
        $bmi < 25.0 => 'Your BMI estimate falls within the typical adult reference range (18.5–24.9). Continue supporting overall wellness through balanced nutrition, regular physical activity, and adequate sleep.',
        $bmi < 30.0 => 'Your BMI estimate falls in the overweight screening range (25.0–29.9). Remember BMI does not measure muscle mass or body fat directly; pairing consistent activity with balanced home-cooked meals supports long-term wellness.',
        default     => 'Your BMI estimate falls in the obesity screening range (30.0+). BMI is only a screening tool—consider scheduling a routine check-up with a physician for a complete, individualized health evaluation.',
    };
    if ($whr && in_array($whr['risk'], ['High Risk', 'Elevated (consult clinician)'], true)) {
        $note .= ' Your waist-to-hip ratio estimate suggests elevated central fat distribution; discussing waist circumference alongside other lab markers with a clinician can offer helpful context.';
    }
    return $note;
}

/**
 * Estimate meal-planner daily calorie reference from TDEE and goal.
 */
function bp_meal_target_calories(?float $tdee, string $goal = 'maintenance', bool $allowDeficit = true): ?int {
    if ($tdee === null) {
        return null;
    }
    $effectiveGoal = ($goal === 'loss' && !$allowDeficit) ? 'maintenance' : $goal;
    return match ($effectiveGoal) {
        'loss' => (int)max(1200, round($tdee - 350)),
        'gain' => (int)round($tdee + 300),
        default => (int)round($tdee),
    };
}

/**
 * Compute all 5 BioPulse assessment metrics from standardized inputs (kg, cm).
 */
function bp_compute_assessment(array $input): array {
    $weightKg = (float)$input['weight_kg'];
    $heightCm = (float)$input['height_cm'];
    $age      = isset($input['age']) && $input['age'] !== '' && $input['age'] !== null ? (int)$input['age'] : null;
    $sex      = !empty($input['sex']) ? (string)$input['sex'] : null;
    $waistCm  = isset($input['waist_cm']) && $input['waist_cm'] !== '' && (float)$input['waist_cm'] > 0 ? (float)$input['waist_cm'] : null;
    $hipCm    = isset($input['hip_cm']) && $input['hip_cm'] !== '' && (float)$input['hip_cm'] > 0 ? (float)$input['hip_cm'] : null;
    $activity = isset($input['activity_level']) && array_key_exists($input['activity_level'], BP_ACTIVITY_MULTIPLIERS)
        ? $input['activity_level'] : 'moderate';
    $safety   = bp_safety_profile($age, !empty($input['is_pregnant']), !empty($input['medical_flag']));

    $bmi   = bp_calculate_bmi($weightKg, $heightCm);
    $bmr   = bp_calculate_bmr($weightKg, $heightCm, $age, $sex);
    $tdee  = bp_calculate_tdee($bmr, $activity);
    $whr   = bp_calculate_whr($waistCm, $hipCm, $sex, $age);
    $range = bp_healthy_weight_range($heightCm, $age);
    $note  = bp_general_wellness_note($bmi, $age, $whr, $safety);

    return [
        'weight_kg'             => round($weightKg, 2),
        'height_cm'             => round($heightCm, 2),
        'age'                   => $age,
        'sex'                   => $sex,
        'waist_cm'              => $waistCm ? round($waistCm, 2) : null,
        'hip_cm'                => $hipCm ? round($hipCm, 2) : null,
        'activity_level'        => $activity,
        'activity_label'        => bp_activity_label($activity),
        'bmi_score'             => $bmi,
        'bmi_category'          => bp_bmi_category($bmi, $age),
        'bmi_color_class'       => bp_bmi_color_class($bmi, $age),
        'is_minor'              => $safety['is_minor'],
        'bmr_kcal'              => $bmr,
        'tdee_kcal'             => $tdee,
        'whr_ratio'             => $whr['ratio'] ?? null,
        'whr_risk'              => $whr['risk'] ?? null,
        'healthy_weight_min_kg' => $range['min_kg'] ?? null,
        'healthy_weight_max_kg' => $range['max_kg'] ?? null,
        'wellness_note'         => $note,
        'safety'                => $safety,
    ];
}

function bp_format_weight(float $kg, string $units = 'metric'): string {
    if ($units === 'imperial') {
        return number_format($kg * 2.20462262, 1) . ' lbs';
    }
    return number_format($kg, 1) . ' kg';
}

function bp_format_height(float $cm, string $units = 'metric'): string {
    if ($units === 'imperial') {
        $totalInches = $cm / 2.54;
        $ft = (int)floor($totalInches / 12);
        $in = (int)round($totalInches - ($ft * 12));
        if ($in === 12) {
            $ft++;
            $in = 0;
        }
        return "{$ft} ft {$in} in";
    }
    return number_format($cm, 1) . ' cm';
}
