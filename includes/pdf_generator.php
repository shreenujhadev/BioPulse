<?php
// includes/pdf_generator.php — Pure-PHP PDF 1.4 report builder (zero dependencies)

class BioPulsePdf {
    private float $width = 595.28;   // A4 portrait pt
    private float $height = 841.89;
    private float $margin = 44.0;
    private float $y = 797.0;
    private array $pages = [];
    private array $images = [];
    private string $currentStream = '';

    public function __construct() {
        $this->addPage();
    }

    private function addPage(): void {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->y = $this->height - $this->margin;
    }

    private function ensureSpace(float $needed): void {
        if (($this->y - $needed) < 58) {
            $this->drawFooterText();
            $this->addPage();
            $this->drawHeaderBar('BioPulse Health & Wellness Report (continued)', '');
        }
    }

    private function esc(string $text): string {
        $map = [
            "\xe2\x80\x93" => '-', "\xe2\x80\x94" => '--',
            "\xe2\x80\x98" => "'", "\xe2\x80\x99" => "'",
            "\xe2\x80\x9c" => '"', "\xe2\x80\x9d" => '"',
            "\xe2\x80\xa2" => '*', "\xe2\x86\x92" => '->',
            "\xc2\xa0" => ' ', "\xe2\x89\xa4" => '<=', "\xe2\x89\xa5" => '>=',
        ];
        $text = strtr($text, $map);
        $text = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function drawRect(float $x, float $y, float $w, float $h, array $rgb): void {
        $r = number_format($rgb[0], 3, '.', '');
        $g = number_format($rgb[1], 3, '.', '');
        $b = number_format($rgb[2], 3, '.', '');
        $this->currentStream .= "q {$r} {$g} {$b} rg {$x} {$y} {$w} {$h} re f Q\n";
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.85, 0.88, 0.91], float $lw = 0.7): void {
        $r = number_format($rgb[0], 3, '.', '');
        $g = number_format($rgb[1], 3, '.', '');
        $b = number_format($rgb[2], 3, '.', '');
        $this->currentStream .= "q {$lw} w {$r} {$g} {$b} RG {$x1} {$y1} m {$x2} {$y2} l S Q\n";
    }

    private function drawText(string $text, float $x, float $y, string $font = 'F1', float $size = 10, array $rgb = [0.09, 0.13, 0.19]): void {
        $safe = $this->esc($text);
        $r = number_format($rgb[0], 3, '.', '');
        $g = number_format($rgb[1], 3, '.', '');
        $b = number_format($rgb[2], 3, '.', '');
        $this->currentStream .= "BT /{$font} {$size} Tf {$r} {$g} {$b} rg 1 0 0 1 {$x} {$y} Tm ({$safe}) Tj ET\n";
    }

    private function registerJpeg(string $path, string $alias): ?string {
        if (!is_readable($path)) {
            return null;
        }
        $info = @getimagesize($path);
        $data = @file_get_contents($path);
        if (!$info || $data === false || ($info[2] ?? 0) !== IMAGETYPE_JPEG) {
            return null;
        }
        $bits = (int)($info['bits'] ?? 8);
        $channels = (int)($info['channels'] ?? 3);
        $colorSpace = $channels === 1 ? '/DeviceGray' : ($channels === 4 ? '/DeviceCMYK' : '/DeviceRGB');
        $this->images[$alias] = [
            'w' => (int)$info[0],
            'h' => (int)$info[1],
            'bits' => $bits,
            'cs' => $colorSpace,
            'data' => $data,
        ];
        return $alias;
    }

    private function drawImage(string $alias, float $x, float $y, float $w, float $h): void {
        $wStr = number_format($w, 2, '.', '');
        $hStr = number_format($h, 2, '.', '');
        $xStr = number_format($x, 2, '.', '');
        $yStr = number_format($y, 2, '.', '');
        $this->currentStream .= "q {$wStr} 0 0 {$hStr} {$xStr} {$yStr} cm /{$alias} Do Q\n";
    }

    public function drawHeaderBar(string $title, string $subtitle): void {
        $barH = $subtitle ? 72 : 44;
        $barY = $this->height - $barH;
        $this->drawRect(0, $barY, $this->width, $barH, [0.110, 0.137, 0.149]);
        $this->drawRect(0, $barY, $this->width, 3, [0.725, 0.510, 0.388]);

        $textX = $this->margin;
        $logoPath = dirname(__DIR__) . '/assets/img/biopulse-mark-pdf.jpg';
        if (isset($this->images['ImLogo']) || $this->registerJpeg($logoPath, 'ImLogo') !== null) {
            $logoSize = $subtitle ? 38.0 : 24.0;
            $logoY = $barY + ($subtitle ? 18.0 : 11.0);
            $this->drawImage('ImLogo', $this->margin, $logoY, $logoSize, $logoSize);
            $textX = $this->margin + $logoSize + 12.0;
        }

        $this->drawText($title, $textX, $barY + ($subtitle ? 40 : 17), 'F2', $subtitle ? 18 : 13, [0.918, 0.906, 0.875]);
        if ($subtitle) {
            $this->drawText($subtitle, $textX, $barY + 20, 'F1', 10, [0.631, 0.678, 0.647]);
        }
        $this->y = $barY - 26;
    }

    public function sectionHeading(string $title): void {
        $this->ensureSpace(34);
        $this->y -= 6;
        $this->drawText(strtoupper($title), $this->margin, $this->y, 'F2', 9.5, [0.110, 0.137, 0.149]);
        $this->y -= 6;
        $this->drawLine($this->margin, $this->y, $this->width - $this->margin, $this->y, [0.725, 0.510, 0.388], 1.1);
        $this->y -= 16;
    }

    public function keyValueGrid(array $pairs): void {
        $colW = ($this->width - (2 * $this->margin) - 16) / 2;
        foreach (array_chunk($pairs, 2) as $row) {
            $this->ensureSpace(44);
            foreach ($row as $idx => $item) {
                $x = $this->margin + ($idx * ($colW + 16));
                $this->drawRect($x, $this->y - 34, $colW, 38, [0.957, 0.949, 0.929]);
                $this->drawText((string)$item[0], $x + 12, $this->y - 11, 'F1', 8.5, [0.325, 0.404, 0.373]);
                $this->drawText((string)$item[1], $x + 12, $this->y - 26, 'F2', 11.5, [0.110, 0.137, 0.149]);
            }
            $this->y -= 48;
        }
    }

    public function paragraph(string $text, float $size = 10, array $rgb = [0.18, 0.22, 0.29], bool $bold = false): void {
        $maxChars = (int)floor(($this->width - 2 * $this->margin) / ($size * 0.51));
        foreach (preg_split('/\R+/', trim($text)) as $para) {
            $wrapped = wordwrap(trim($para), max(30, $maxChars), "\n", true);
            foreach (explode("\n", $wrapped) as $line) {
                $this->ensureSpace($size + 6);
                $this->drawText($line, $this->margin, $this->y, $bold ? 'F2' : 'F1', $size, $rgb);
                $this->y -= ($size + 5);
            }
            $this->y -= 4;
        }
    }

    public function simpleTable(array $headers, array $rows, array $colWidths): void {
        $totalW = array_sum($colWidths);
        $this->ensureSpace(26);
        $this->drawRect($this->margin, $this->y - 16, $totalW, 20, [0.918, 0.906, 0.875]);
        $x = $this->margin;
        foreach ($headers as $i => $h) {
            $this->drawText($h, $x + 6, $this->y - 10, 'F2', 8.5, [0.110, 0.137, 0.149]);
            $x += $colWidths[$i];
        }
        $this->y -= 20;

        foreach ($rows as $rowIdx => $r) {
            $this->ensureSpace(20);
            if ($rowIdx % 2 === 1) {
                $this->drawRect($this->margin, $this->y - 14, $totalW, 18, [0.965, 0.957, 0.941]);
            }
            $x = $this->margin;
            foreach ($r as $i => $cell) {
                $maxLen = max(8, (int)floor($colWidths[$i] / 5.2));
                $txt = (string)$cell;
                if (strlen($txt) > $maxLen) {
                    $txt = substr($txt, 0, $maxLen - 2) . '..';
                }
                $this->drawText($txt, $x + 6, $this->y - 9, 'F1', 8.5, [0.110, 0.137, 0.149]);
                $x += $colWidths[$i];
            }
            $this->y -= 18;
        }
        $this->y -= 8;
    }

    private function drawFooterText(): void {
        $this->drawLine($this->margin, 44, $this->width - $this->margin, 44, [0.831, 0.812, 0.769], 0.6);
        $this->drawText(
            'BioPulse Health & Wellness Report  |  Informational estimates only -- not a medical diagnosis.',
            $this->margin,
            30,
            'F1',
            7.6,
            [0.325, 0.404, 0.373]
        );
        $this->drawText(
            'Created by Shreenu Jha',
            $this->width - $this->margin - 84.0,
            30,
            'F1',
            7.4,
            [0.631, 0.678, 0.647]
        );
    }

    public function output(): string {
        $this->drawFooterText();
        $this->pages[] = $this->currentStream;

        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $kids = [];
        $nextId = 5;
        $xObjEntries = [];
        foreach ($this->images as $alias => $img) {
            $imgId = $nextId++;
            $imgLen = strlen($img['data']);
            $objects[$imgId] = "<< /Type /XObject /Subtype /Image /Width {$img['w']} /Height {$img['h']} /ColorSpace {$img['cs']} /BitsPerComponent {$img['bits']} /Filter /DCTDecode /Length {$imgLen} >>\nstream\n{$img['data']}\nendstream";
            $xObjEntries[] = "/{$alias} {$imgId} 0 R";
        }
        $xObjDict = $xObjEntries ? ' /XObject << ' . implode(' ', $xObjEntries) . ' >>' : '';

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->width} {$this->height}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>{$xObjDict} >> /Contents {$contentId} 0 R >>";
            $kids[] = "{$pageId} 0 R";
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $infoId = $nextId++;
        $objects[$infoId] = '<< /Title (BioPulse Health & Wellness Report) /Author (Shreenu Jha) /Creator (BioPulse) /Producer (BioPulse) >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info {$infoId} 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }
}

function bp_build_health_pdf(array $user, ?array $latest, array $history, string $units = 'metric'): string {
    $pdf = new BioPulsePdf();
    $displayName = ($user['full_name'] ?? '') ?: ($user['username'] ?? 'User');
    $dateStr = date('F j, Y');

    $pdf->drawHeaderBar('BioPulse Health & Wellness Report', "Prepared for {$displayName}  |  Generated {$dateStr}");

    if (!$latest) {
        $pdf->sectionHeading('Assessment Summary');
        $pdf->paragraph('No health assessment records exist yet for this account. Complete an assessment inside BioPulse to populate your report.');
        return $pdf->output();
    }

    $ageVal = isset($latest['age']) && $latest['age'] !== null ? (int)$latest['age'] : (isset($user['age']) && $user['age'] !== null ? (int)$user['age'] : null);
    $assessmentDate = date('F j, Y \a\t g:i A', strtotime($latest['created_at']));
    $pdf->sectionHeading('User & Assessment Details');
    $details = sprintf('User: %s   |   Assessment Date: %s', $displayName, $assessmentDate);
    if ($ageVal !== null) {
        $details .= "   |   Age: {$ageVal}";
    }
    $pdf->paragraph($details, 9.5, [0.30, 0.36, 0.44]);

    $heightStr = bp_format_height((float)$latest['height_cm'], $units);
    $weightStr = bp_format_weight((float)$latest['weight_kg'], $units);
    $cat = $latest['bmi_category'] ?: bp_bmi_category((float)$latest['bmi_score'], $ageVal);
    $bmiVal = number_format((float)$latest['bmi_score'], 1) . ' (' . $cat . ')';
    $range = bp_healthy_weight_range((float)$latest['height_cm'], $ageVal);
    $rangeStr = $range
        ? (bp_format_weight($range['min_kg'], $units) . ' - ' . bp_format_weight($range['max_kg'], $units))
        : 'N/A (under 18)';

    $grid = [
        ['Height', $heightStr],
        ['Weight', $weightStr],
        ['BMI & Classification', $bmiVal],
        ['Healthy Weight Reference (est.)', $rangeStr],
    ];
    if (!empty($latest['bmr_kcal'])) {
        $grid[] = ['Estimated BMR (Mifflin-St Jeor)', number_format((float)$latest['bmr_kcal'], 0) . ' kcal/day'];
    }
    if (!empty($latest['tdee_kcal'])) {
        $grid[] = ['Estimated TDEE', number_format((float)$latest['tdee_kcal'], 0) . ' kcal/day'];
    }
    if (!empty($latest['whr_ratio'])) {
        $grid[] = ['Waist-to-Hip Ratio', $latest['whr_ratio'] . ' (' . ($latest['whr_risk'] ?? 'N/A') . ')'];
    }
    $pdf->keyValueGrid($grid);

    if (!empty($latest['ai_suggestion'])) {
        $pdf->sectionHeading('General Wellness Suggestions');
        $pdf->paragraph((string)$latest['ai_suggestion']);
    }

    if (count($history) > 1) {
        $pdf->sectionHeading('Historical Progress Summary');
        $oldest = end($history);
        $newest = reset($history);
        $diffW = (float)$newest['weight_kg'] - (float)$oldest['weight_kg'];
        $diffB = (float)$newest['bmi_score'] - (float)$oldest['bmi_score'];
        $signW = $diffW > 0 ? '+' : '';
        $signB = $diffB > 0 ? '+' : '';
        $pdf->paragraph(
            sprintf(
                'Across %d recorded assessments (%s to %s), weight changed by %s%.1f kg and BMI changed by %s%.1f.',
                count($history),
                date('M j, Y', strtotime($oldest['created_at'])),
                date('M j, Y', strtotime($newest['created_at'])),
                $signW, $diffW,
                $signB, $diffB
            ),
            9.5,
            [0.20, 0.25, 0.32]
        );

        $rows = [];
        foreach (array_slice($history, 0, 14) as $h) {
            $hAge = isset($h['age']) && $h['age'] !== null ? (int)$h['age'] : null;
            $rows[] = [
                date('Y-m-d', strtotime($h['created_at'])),
                bp_format_weight((float)$h['weight_kg'], $units),
                bp_format_height((float)$h['height_cm'], $units),
                number_format((float)$h['bmi_score'], 1),
                $h['bmi_category'] ?: bp_bmi_category((float)$h['bmi_score'], $hAge),
            ];
        }
        $pdf->simpleTable(['Date', 'Weight', 'Height', 'BMI', 'Classification'], $rows, [86, 88, 88, 58, 187]);
    }

    $pdf->sectionHeading('Health Disclaimer');
    $pdf->paragraph(
        'BioPulse is an informational wellness platform, not a medical diagnostic tool. BMI, BMR, TDEE, WHR, and healthy weight reference ranges are general statistical estimates and do not account for body composition, clinical lab markers, or underlying conditions. Adult BMI categories do not apply to children and adolescents under 18. Always consult a qualified healthcare professional before making dietary or exercise changes.',
        8.6,
        [0.40, 0.45, 0.52]
    );

    return $pdf->output();
}
