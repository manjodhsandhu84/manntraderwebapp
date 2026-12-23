<?php
// Sends a test email with the MAIL_ settings in .env:  php bin/test-mail.php your-email@example.com
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/core/mail.php';
$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php bin/test-mail.php your-email@example.com\n"); exit(1); }
echo "Sending...\n";
[$text, $html] = mail_body('there', 'This is a test. Your website can send email.', null, []);
if ($err = send_mail($to, '', 'Test email from your website', $text, $html)) { fwrite(STDERR, "Not sent: $err\nCheck MAIL_HOST, MAIL_PORT, MAIL_USER and MAIL_PASS in .env. MAIL_PASS must be an app password, not the mailbox's normal password.\n"); exit(1); }
echo "Sent. Check the inbox, and the spam folder.\n";
