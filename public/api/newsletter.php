<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
session_boot();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'error' => 'Session expired. Refresh the page.'], 403);
$email = filter_var(trim(input_str($_POST, 'email')), FILTER_VALIDATE_EMAIL);
if (!$email || strlen($email) > 190) json_out(['ok' => false, 'error' => 'Enter a valid email address.'], 422);
if ($pdo = db()) {
    try { $pdo->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)')->execute([$email]); } catch (Throwable $e) {}
}
json_out(['ok' => true]);
