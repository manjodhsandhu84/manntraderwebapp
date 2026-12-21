<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/auth.php';
session_boot();
// POST + CSRF only, so another site can't log a shopper out with a link or image.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    logout_user();
    session_id(session_create_id());   // fresh, empty session just to carry the message
    session_boot();
    $_SESSION['flash'] = 'You have been logged out.';
}
header('Location: /');
exit;
