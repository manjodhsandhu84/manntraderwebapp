<?php
// Sends email through the mailbox set in .env (MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS).
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/phpmailer/Exception.php';
require_once __DIR__ . '/../lib/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../lib/phpmailer/SMTP.php';

function mail_ready(): bool { return cfg('MAIL_HOST', '') !== '' && cfg('MAIL_USER', '') !== '' && cfg('MAIL_PASS', '') !== ''; }

// Returns null when the mail server accepted the message, otherwise the reason (for the log or bin/test-mail.php, never for customers).
function send_mail(string $to, string $name, string $subject, string $text, string $html): ?string {
    if (!mail_ready()) return 'MAIL_HOST, MAIL_USER and MAIL_PASS are not all set in .env.';
    $host = (string)cfg('MAIL_HOST'); $port = (int)cfg('MAIL_PORT', 587); $pass = (string)cfg('MAIL_PASS');
    if (preg_match('/(gmail|yahoo)\.com$/i', $host)) $pass = str_replace(' ', '', $pass);   // app passwords are shown with spaces
    $m = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $m->isSMTP(); $m->Host = $host; $m->Port = $port; $m->SMTPAuth = true; $m->Username = (string)cfg('MAIL_USER'); $m->Password = $pass; $m->Timeout = 12; $m->getSMTPInstance()->Timelimit = 12;   // seconds; a silent server must not keep the customer waiting
        if (in_array($host, ['127.0.0.1', 'localhost'], true)) { $m->SMTPSecure = ''; $m->SMTPAutoTLS = false; }   // a mail server on this computer
        else $m->SMTPSecure = $port === 465 ? $m::ENCRYPTION_SMTPS : $m::ENCRYPTION_STARTTLS;                        // always encrypted elsewhere
        $m->CharSet = $m::CHARSET_UTF8;
        $m->setFrom((string)cfg('MAIL_FROM', cfg('MAIL_USER')), (string)cfg('STORE_NAME', 'Mann Traders')); $m->addAddress($to, $name);
        $m->Subject = $subject; $m->isHTML(true); $m->Body = $html; $m->AltBody = $text;
        $m->send();
        return null;
    } catch (Throwable $e) { return $m->ErrorInfo ?: $e->getMessage(); }
}

// The same plain layout for every email, as [text, html]. $intro comes before the large $code (if any), $lines after it.
function mail_body(string $name, string $intro, ?string $code, array $lines): array {
    $store = (string)cfg('STORE_NAME', 'Mann Traders'); $hello = 'Hello ' . (strtok($name, ' ') ?: $name) . ','; $sign = $store . ', ' . store_phone();
    $p = fn(string $t, string $css = '') => '<p style="margin:0 0 16px;' . $css . '">' . e($t) . '</p>';
    $html = '<div style="font-family:Arial,sans-serif;font-size:16px;line-height:1.5;color:#1A1B21;max-width:480px;padding:24px">' . $p($store, 'font-size:18px;font-weight:bold;color:#1E3A8A') . $p($hello) . $p($intro)
        . ($code ? $p($code, 'font-size:32px;font-weight:bold;letter-spacing:6px') : '') . implode('', array_map($p, $lines)) . $p($sign, 'color:#444651;font-size:14px') . '</div>';
    return [implode("\n\n", array_filter(array_merge([$hello, $intro, $code], $lines, [$sign]))) . "\n", $html];
}
