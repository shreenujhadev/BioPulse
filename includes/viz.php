<?php
// includes/viz.php — Reusable BioPulse health data visualization components
// Principles: actual value + what it represents + honest non-diagnostic interpretation.
// Never invents thresholds, targets, or missing measurements.

require_once __DIR__ . '/health.php';

/**
 * Plot actual weight against estimated adult healthy weight reference range (BMI 18.5-24.9).
 * Clearly distinguishes estimated reference range from a personal user goal.
 */
function bp_viz_weight_range(float $weightKg, ?float $minKg, ?float $maxKg, string $units = 'metric', bool $isMinor = false): string {
    if ($isMinor || !$minKg || !$maxKg || $maxKg <= $minKg) {
        return '<div class="viz-empty-note">Reference range not applied under age 18. Consult pediatric growth percentiles.</div>';
    }
    $pad = max(12.0, ($maxKg - $minKg) * 0.55);
    $scaleMin = max(20.0, $minKg - $pad);
    $scaleMax = $maxKg + $pad;
    $span = max(1.0, $scaleMax - $scaleMin);

    $bandStart = round(max(0, min(100, (($minKg - $scaleMin) / $span) * 100)), 2);
    $bandWidth = round(max(4, min(100 - $bandStart, (($maxKg - $minKg) / $span) * 100)), 2);
    $markerPct = round(max(1.5, min(98.5, (($weightKg - $scaleMin) / $span) * 100)), 2);

    if ($weightKg < $minKg) {
        $status = 'Below est. ref.';
        $tone = 'info';
    } elseif ($weightKg > $maxKg) {
        $status = 'Above est. ref.';
        $tone = 'warning';
    } else {
        $status = 'Within est. ref.';
        $tone = 'normal';
    }

    $minStr = bp_format_weight($minKg, $units);
    $maxStr = bp_format_weight($maxKg, $units);
    $curStr = bp_format_weight($weightKg, $units);

    ob_start();
    ?>
    <div class="viz-range" role="img" aria-label="Weight <?= bp_e($curStr) ?> compared to estimated healthy weight reference <?= bp_e($minStr) ?> to <?= bp_e($maxStr) ?> (<?= bp_e($status) ?>)">
        <div class="viz-range-head">
            <span class="viz-status viz-tone-<?= bp_e($tone) ?>"><?= bp_e($status) ?></span>
            <span class="viz-range-vals" data-range-min-kg="<?= bp_e($minKg) ?>" data-range-max-kg="<?= bp_e($maxKg) ?>">
                <?= bp_e($minStr) ?> &ndash; <?= bp_e($maxStr) ?>
            </span>
        </div>
        <div class="viz-range-track">
            <span class="viz-range-band" style="left:<?= $bandStart ?>%; width:<?= $bandWidth ?>%;"></span>
            <span class="viz-range-pin viz-tone-<?= bp_e($tone) ?>" style="left:<?= $markerPct ?>%;" title="Recorded: <?= bp_e($curStr) ?>"></span>
        </div>
        <div class="viz-range-labels">
            <span>Est. ref. band (BMI 18.5&ndash;24.9)</span>
            <span>Not a personal target</span>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Energy Expenditure comparison bar: Resting (BMR) vs Estimated Activity (TDEE - BMR).
 */
function bp_viz_energy_bar(?float $bmr, ?float $tdee): string {
    if (!$bmr || !$tdee || $tdee <= 0) {
        return '<div class="viz-empty-note">Add age, sex &amp; activity level in Calculators to visualize BMR vs TDEE.</div>';
    }
    $bmrPct = max(25, min(92, (int)round(($bmr / $tdee) * 100)));
    $actPct = 100 - $bmrPct;
    $actKcal = max(0, $tdee - $bmr);

    ob_start();
    ?>
    <div class="viz-energy" role="img" aria-label="Estimated BMR <?= (int)round($bmr) ?> kcal (<?= $bmrPct ?> percent) and activity expenditure <?= (int)round($actKcal) ?> kcal (<?= $actPct ?> percent)">
        <div class="viz-energy-track">
            <span class="viz-seg-bmr" style="width:<?= $bmrPct ?>%;"></span>
            <span class="viz-seg-act" style="width:<?= $actPct ?>%;"></span>
        </div>
        <div class="viz-energy-legend">
            <span class="viz-leg-item"><i class="viz-dot viz-dot-bmr"></i>Resting (BMR) <strong><?= bp_e(number_format($bmr, 0)) ?></strong> kcal (<?= $bmrPct ?>%)</span>
            <span class="viz-leg-item"><i class="viz-dot viz-dot-act"></i>Activity est. <strong><?= bp_e(number_format($actKcal, 0)) ?></strong> kcal (<?= $actPct ?>%)</span>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * WHO Waist-to-Hip Ratio screening scale (adult sex-aware cutoffs only).
 */
function bp_viz_whr_scale(?float $ratio, ?string $sex, ?int $age = null): string {
    if (!$ratio || $ratio <= 0) {
        return '<div class="viz-empty-note">Optional: add waist &amp; hip in Calculators to visualize WHR screening bands.</div>';
    }
    if ($age !== null && $age < 18) {
        return '<div class="viz-empty-note">WHR ' . bp_e(number_format($ratio, 2)) . ' — adult WHO risk cutoffs do not apply under age 18.</div>';
    }

    $scaleMin = 0.65;
    $scaleMax = 1.15;
    $span = $scaleMax - $scaleMin;
    if ($sex === 'female') {
        $c1 = 0.80; $c2 = 0.85;
        $labelText = 'WHO adult female ref: ≤0.80 low · 0.81–0.85 mod · >0.85 high';
        $tone = $ratio <= 0.80 ? 'normal' : ($ratio <= 0.85 ? 'warning' : 'danger');
    } elseif ($sex === 'male') {
        $c1 = 0.90; $c2 = 0.99;
        $labelText = 'WHO adult male ref: ≤0.90 low · 0.91–0.99 mod · >0.99 high';
        $tone = $ratio <= 0.90 ? 'normal' : ($ratio <= 0.99 ? 'warning' : 'danger');
    } else {
        $c1 = 0.85; $c2 = 0.95;
        $labelText = 'General ref (sex unspecified): ≤0.85 low–mod · >0.85 elevated';
        $tone = $ratio <= 0.85 ? 'normal' : 'warning';
    }

    $w1 = round((($c1 - $scaleMin) / $span) * 100, 1);
    $w2 = round((($c2 - $c1) / $span) * 100, 1);
    $w3 = round(max(0, 100 - $w1 - $w2), 1);
    $pinPct = round(max(2, min(98, (($ratio - $scaleMin) / $span) * 100)), 1);
    $riskArr = bp_calculate_whr($ratio, 1.0, $sex, $age);
    $riskText = $riskArr['risk'] ?? '';

    ob_start();
    ?>
    <div class="viz-whr" role="img" aria-label="Waist-to-Hip ratio <?= bp_e(number_format($ratio, 2)) ?>, <?= bp_e($riskText) ?>">
        <div class="viz-range-head">
            <strong class="viz-whr-val"><?= bp_e(number_format($ratio, 2)) ?></strong>
            <span class="viz-status viz-tone-<?= bp_e($tone) ?>"><?= bp_e($riskText) ?></span>
        </div>
        <div class="viz-seg-track">
            <span class="viz-seg viz-seg-low" style="width:<?= $w1 ?>%;"></span>
            <span class="viz-seg viz-seg-mod" style="width:<?= $w2 ?>%;"></span>
            <span class="viz-seg viz-seg-high" style="width:<?= $w3 ?>%;"></span>
            <span class="viz-seg-pin" style="left:<?= $pinPct ?>%;"></span>
        </div>
        <div class="viz-caption"><?= bp_e($labelText) ?></div>
    </div>
    <?php
    return ob_get_clean();
}
