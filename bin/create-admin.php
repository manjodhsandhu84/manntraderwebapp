<?php
// Creates (or resets the password of) a Super Admin. Run from the project folder:
//   php bin/create-admin.php "Your Name" you@example.com
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/core/catalog.php';

[$script, $name, $email] = array_pad($argv, 3, null);
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Usage: php bin/create-admin.php \"Full Name\" email@example.com\n"); exit(1); }
$pdo = db();
if (!$pdo) { fwrite(STDERR, "Cannot connect to the database. Check DB_USER and DB_PASS in .env and that schema.sql is imported.\n"); exit(1); }

$password = getenv('ADMIN_PASSWORD') ?: '';
if ($password === '') {
    echo "Password (at least 10 characters): ";
    @system('stty -echo 2>/dev/null'); $password = trim((string)fgets(STDIN)); @system('stty echo 2>/dev/null'); echo "\n";
}
if (strlen($password) < 10) { fwrite(STDERR, "Password must be at least 10 characters.\n"); exit(1); }

$email = strtolower($email);
$hash = password_hash($password, PASSWORD_DEFAULT);
$st = $pdo->prepare('SELECT id FROM admin_users WHERE email = ?'); $st->execute([$email]);
if ($id = $st->fetchColumn()) {
    $pdo->prepare("UPDATE admin_users SET name=?, password_hash=?, role='super_admin', is_active=1 WHERE id=?")->execute([$name, $hash, $id]);
    echo "Updated existing admin $email (password reset, role super_admin).\n";
} else {
    $pdo->prepare("INSERT INTO admin_users (name, email, password_hash, role) VALUES (?,?,?, 'super_admin')")->execute([$name, $email, $hash]);
    echo "Super Admin created: $email\nSign in at /admin/login.php\n";
}
