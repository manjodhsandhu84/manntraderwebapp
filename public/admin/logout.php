<?php
require_once __DIR__ . '/../../app/core/admin.php';
admin_session_boot();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) admin_logout();
header('Location: /admin/login.php');
