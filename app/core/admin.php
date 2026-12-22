<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

const ADMIN_IDLE_SECONDS = 7200;     // sign out after 2 hours without activity
const LOGIN_MAX_FAILS    = 5;        // per IP or per email ...
const LOGIN_WINDOW_MIN   = 15;       // ... within this many minutes

// Admin uses its own session cookie (path /admin), separate from the customer session.
function admin_session_boot(): void {
    if (session_status() !== PHP_SESSION_NONE) return;
    session_name('mt_admin');
    session_set_cookie_params(['path' => '/admin', 'httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function admin_current(): ?array {
    admin_session_boot();
    if (empty($_SESSION['admin_id'])) return null;
    if (time() - ($_SESSION['admin_seen'] ?? 0) > ADMIN_IDLE_SECONDS) { admin_logout(); return null; }
    $_SESSION['admin_seen'] = time();
    return ['id' => $_SESSION['admin_id'], 'name' => $_SESSION['admin_name'], 'role' => $_SESSION['admin_role']];
}

// Call at the top of every admin page. $roles = roles allowed to see it.
function require_admin(array $roles = ['super_admin', 'manager', 'staff']): array {
    $a = admin_current();
    if (!$a) { header('Location: /admin/login.php'); exit; }
    if (!in_array($a['role'], $roles, true)) { http_response_code(403); exit('You do not have permission to open this page.'); }
    return $a;
}

function admin_logout(): void {
    admin_session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'] ?? '', $c['secure'], $c['httponly']); }
    session_destroy();
}

function login_blocked(PDO $pdo, string $ip, string $email): bool {
    $st = $pdo->prepare("SELECT COUNT(*) FROM admin_login_attempts WHERE attempted_at > (NOW() - INTERVAL " . LOGIN_WINDOW_MIN . " MINUTE) AND (ip = ? OR email = ?)");
    $st->execute([$ip, $email]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_FAILS;
}

// Returns null on success, or an error message for the form.
function admin_login(PDO $pdo, string $email, string $password): ?string {
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
    $email = strtolower(substr($email, 0, 190));
    if (login_blocked($pdo, $ip, $email)) return 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';

    $st = $pdo->prepare('SELECT id, name, password_hash, role FROM admin_users WHERE email = ? AND is_active = 1');
    $st->execute([$email]);
    $u = $st->fetch();
    // Always run a hash check so timing does not reveal whether the email exists.
    $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABCD';
    $ok = password_verify($password, $hash) && $u;
    if (!$ok) {
        $pdo->prepare('INSERT INTO admin_login_attempts (ip, email) VALUES (?, ?)')->execute([$ip, $email]);
        return 'Invalid email or password.';
    }
    $pdo->prepare('DELETE FROM admin_login_attempts WHERE email = ?')->execute([$email]);
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);
    session_regenerate_id(true);
    $_SESSION = ['admin_id' => (int)$u['id'], 'admin_name' => $u['name'], 'admin_role' => $u['role'], 'admin_seen' => time()];
    return null;
}

function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

// ---- Image uploads --------------------------------------------------------------------------
const UPLOAD_MAX_BYTES = 3145728;     // 3 MB per image
const UPLOAD_MAX_IMAGES = 8;

// What this server really accepts: PHP's own limits can be lower than ours.
function upload_file_limit(): int { return min(array_filter([UPLOAD_MAX_BYTES, ini_bytes('upload_max_filesize')])); }
function upload_total_limit(): int { $p = ini_bytes('post_max_size'); return $p ? max(0, $p - 262144) : PHP_INT_MAX; }   // leaves room for the text fields
function mb_label(int $bytes): string { return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.') . ' MB'; }

// Validates and stores uploaded images. Returns [paths (relative to web root), errors].
function save_uploaded_images(array $files, int $alreadyHave = 0): array {
    $saved = []; $errors = [];
    if (empty($files['name'][0] ?? '')) return [$saved, $errors];
    $dir = dirname(__DIR__, 2) . '/public/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return [[], ['Could not create the uploads folder.']];
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $n = count($files['name']);
    if ($alreadyHave + $n > UPLOAD_MAX_IMAGES) return [[], ['A product can have at most ' . UPLOAD_MAX_IMAGES . ' images.']];
    for ($i = 0; $i < $n; $i++) {
        $label = $files['name'][$i] !== '' ? basename($files['name'][$i]) : 'image ' . ($i + 1);
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($files['error'][$i] !== UPLOAD_ERR_OK)       { $errors[] = "$label could not be uploaded (error code {$files['error'][$i]})."; continue; }
        if ($files['size'][$i] > UPLOAD_MAX_BYTES)       { $errors[] = "$label is larger than 3 MB."; continue; }
        if (!is_uploaded_file($files['tmp_name'][$i]))   { $errors[] = "$label was not a valid upload."; continue; }
        $info = @getimagesize($files['tmp_name'][$i]);   // reads the real file header, not the file name
        if (!$info || !isset($types[$info[2]]))           { $errors[] = "$label is not a JPG, PNG or WebP image."; continue; }
        if ($info[0] < 200 || $info[1] < 200 || $info[0] > 6000 || $info[1] > 6000) { $errors[] = "$label must be between 200 and 6000 pixels wide and tall."; continue; }
        $name = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
        if (!move_uploaded_file($files['tmp_name'][$i], "$dir/$name")) { $errors[] = "$label could not be saved."; continue; }
        $saved[] = "uploads/products/$name";
    }
    if ($errors) { foreach ($saved as $p) @unlink(dirname(__DIR__, 2) . '/public/' . $p); return [[], $errors]; }
    return [$saved, []];
}
function delete_image_files(array $paths): void {
    foreach ($paths as $p) if (preg_match('#^uploads/products/[a-f0-9]+\.(jpg|png|webp)$#', $p)) @unlink(dirname(__DIR__, 2) . '/public/' . $p);
}
