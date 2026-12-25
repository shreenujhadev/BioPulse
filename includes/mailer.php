<?php
// includes/mailer.php — Zero-dependency backend SMTP email client (TLS/STARTTLS)
// Reads credentials strictly from backend config/env.php or environment variables.

require_once __DIR__ . '/bootstrap.php';

function bp_mail_config(): array {
    $env = bp_env();
    $get = static function (string $key, string $default = '') use ($env): string {
        if (array_key_exists($key, $env) && $env[$key] !== null) {
            return trim((string)$env[$key]);
        }
        $v = getenv($key);
        return $v !== false ? trim((string)$v) : $default;
    };

    $host = $get('SMTP_HOST');
    $port = (int)($get('SMTP_PORT', '587') ?: 587);
    $user = $get('SMTP_USER');
    $pass = $get('SMTP_PASS');
    $secure = strtolower($get('SMTP_SECURE', $port === 465 ? 'ssl' : 'tls'));
    $fromEmail = $get('MAIL_FROM', $user);
    $fromName = $get('MAIL_FROM_NAME', 'BioPulse');

    return [
        'configured' => ($host !== '' && $fromEmail !== '' && filter_var($fromEmail, FILTER_VALIDATE_EMAIL) !== false),
        'host'       => $host,
        'port'       => $port,
        'user'       => $user,
        'pass'       => $pass,
        'secure'     => in_array($secure, ['ssl', 'tls', 'none'], true) ? $secure : 'tls',
        'from_email' => $fromEmail,
        'from_name'  => $fromName,
    ];
}

function bp_smtp_configured(): bool {
    return bp_mail_config()['configured'];
}

function bp_smtp_read_response($fp): string {
    $data = '';
    while (!feof($fp)) {
        $line = fgets($fp, 515);
        if ($line === false) break;
        $data .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function bp_smtp_expect($fp, array $codes): array {
    $resp = bp_smtp_read_response($fp);
    $code = (int)substr($resp, 0, 3);
    if (!in_array($code, $codes, true)) {
        return ['ok' => false, 'code' => $code, 'resp' => trim($resp)];
    }
    return ['ok' => true, 'code' => $code, 'resp' => trim($resp)];
}

function bp_smtp_cmd($fp, string $cmd, array $expect): array {
    fwrite($fp, $cmd . "\r\n");
    return bp_smtp_expect($fp, $expect);
}

/**
 * Send a plain-text + HTML email via SMTP. Never logs raw email bodies, tokens, or credentials.
 */
function bp_send_mail(string $toEmail, string $subject, string $htmlBody, string $textBody): array {
    $cfg = bp_mail_config();
    if (!$cfg['configured']) {
        error_log('BioPulse mailer: SMTP not configured (set SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, MAIL_FROM).');
        return [
            'ok' => false,
            'configured' => false,
            'error' => 'Email delivery is not configured on this server yet.',
        ];
    }

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'configured' => true, 'error' => 'Invalid recipient email address.'];
    }

    // Prevent header injection
    $cleanSubject = preg_replace('/[\r\n]+/', ' ', $subject);
    $cleanFromName = preg_replace('/[\r\n"<>]+/', '', $cfg['from_name']);
    $remote = ($cfg['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'];

    $ctx = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log('BioPulse mailer: SMTP connection failed (' . $errno . ')');
        return ['ok' => false, 'configured' => true, 'error' => 'Could not connect to email server. Please try again later.'];
    }
    stream_set_timeout($fp, 12);

    $closeFail = static function (string $stage) use ($fp): array {
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
        error_log('BioPulse mailer: SMTP failed at ' . $stage);
        return ['ok' => false, 'configured' => true, 'error' => 'Email could not be sent right now. Please try again later.'];
    };

    if (!bp_smtp_expect($fp, [220])['ok']) return $closeFail('greeting');

    $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';
    if (!bp_smtp_cmd($fp, "EHLO {$ehloHost}", [250])['ok']) return $closeFail('EHLO');

    if ($cfg['secure'] === 'tls') {
        if (!bp_smtp_cmd($fp, 'STARTTLS', [220])['ok']) return $closeFail('STARTTLS');
        $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
        if (!$cryptoOk) return $closeFail('TLS handshake');
        if (!bp_smtp_cmd($fp, "EHLO {$ehloHost}", [250])['ok']) return $closeFail('EHLO post-TLS');
    }

    if ($cfg['user'] !== '') {
        if (!bp_smtp_cmd($fp, 'AUTH LOGIN', [334])['ok']) return $closeFail('AUTH LOGIN');
        if (!bp_smtp_cmd($fp, base64_encode($cfg['user']), [334])['ok']) return $closeFail('AUTH user');
        if (!bp_smtp_cmd($fp, base64_encode($cfg['pass']), [235])['ok']) return $closeFail('AUTH pass');
    }

    if (!bp_smtp_cmd($fp, "MAIL FROM:<{$cfg['from_email']}>", [250])['ok']) return $closeFail('MAIL FROM');
    if (!bp_smtp_cmd($fp, "RCPT TO:<{$toEmail}>", [250, 251])['ok']) return $closeFail('RCPT TO');
    if (!bp_smtp_cmd($fp, 'DATA', [354])['ok']) return $closeFail('DATA');

    $boundary = 'bp_' . bin2hex(random_bytes(12));
    $headers = [
        "From: \"{$cleanFromName}\" <{$cfg['from_email']}>",
        "To: <{$toEmail}>",
        "Subject: =?UTF-8?B?" . base64_encode($cleanSubject) . "?=",
        'Date: ' . date('r'),
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
    ];

    $safeText = preg_replace('/^\./m', '..', str_replace("\r\n", "\n", $textBody));
    $safeHtml = preg_replace('/^\./m', '..', str_replace("\r\n", "\n", $htmlBody));

    $message = implode("\r\n", $headers) . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $safeText . "\r\n\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $safeHtml . "\r\n\r\n"
        . "--{$boundary}--\r\n.";

    if (!bp_smtp_cmd($fp, $message, [250])['ok']) return $closeFail('body');

    @fwrite($fp, "QUIT\r\n");
    @fclose($fp);
    return ['ok' => true, 'configured' => true];
}

function bp_email_template(string $heading, string $intro, string $ctaLabel, string $ctaUrl, string $footnote): array {
    $safeHeading = htmlspecialchars($heading, ENT_QUOTES, 'UTF-8');
    $safeIntro = htmlspecialchars($intro, ENT_QUOTES, 'UTF-8');
    $safeLabel = htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
    $safeFootnote = htmlspecialchars($footnote, ENT_QUOTES, 'UTF-8');

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#F4F5F7;font-family:Inter,Arial,sans-serif;color:#17191C;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #DCE1E6;border-radius:12px;overflow:hidden;">
    <tr>
      <td style="padding:20px 24px;background:#17191C;color:#F2F4F6;font-size:18px;font-weight:700;">Bio<span style="color:#FF4B32;">Pulse</span></td>
    </tr>
    <tr>
      <td style="padding:24px;">
        <h1 style="margin:0 0 12px;font-size:20px;color:#17191C;">{$safeHeading}</h1>
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#59636E;">{$safeIntro}</p>
        <p style="margin:0 0 20px;">
          <a href="{$safeUrl}" style="display:inline-block;padding:12px 22px;background:#FF4B32;color:#17191C;text-decoration:none;border-radius:8px;font-size:14px;font-weight:700;">{$safeLabel}</a>
        </p>
        <p style="margin:0 0 14px;font-size:12px;line-height:1.5;color:#76818C;word-break:break-all;">If the button doesn't work, copy and paste this link:<br>{$safeUrl}</p>
        <hr style="border:none;border-top:1px solid #DCE1E6;margin:20px 0;">
        <p style="margin:0;font-size:12px;line-height:1.5;color:#76818C;">{$safeFootnote}</p>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

    $text = "{$heading}\n\n{$intro}\n\n{$ctaLabel}: {$ctaUrl}\n\n{$footnote}\n";
    return ['html' => $html, 'text' => $text];
}
