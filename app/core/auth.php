<?php
// Customer accounts: register, log in, log out, and the signed-in user.
// Passwords are stored only as password_hash() values. The session keeps just the user id.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

function current_user(): ?array {
    static $cache = [];
    session_boot();
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (!$id) return null;
    if (array_key_exists($id, $cache)) return $cache[$id];
    $user = null;
    if ($id && ($pdo = db())) {
        try {
            $st = $pdo->prepare('SELECT id, name, email, mobile, password_hash FROM users WHERE id = ? AND is_active = 1');
            $st->execute([$id]);
            $user = $st->fetch() ?: null;
            // A new password signs out every other device. Logins from before this check existed are kept once.
            if ($user) {
                $mark = password_mark($user['password_hash']); unset($user['password_hash']);
                if (($_SESSION['pw_mark'] ??= $mark) !== $mark) $user = null;
            }
        } catch (Throwable $e) { $user = null; }
        if (!$user) unset($_SESSION['user_id'], $_SESSION['pw_mark']);   // account deleted or disabled, or password changed
    }
    return $cache[$id] = $user;
}

// Changes whenever the password does. Kept in the session instead of anything secret.
function password_mark(string $hash): string { return substr(hash('sha256', $hash), 0, 16); }
function is_logged_in(): bool { return current_user() !== null; }

// Only same-site paths are allowed as a post-login destination (stops open redirects like //evil.com).
function safe_next(?string $next, string $fallback = '/'): string {
    $next = (string)$next;
    if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//') || str_contains($next, '\\') || preg_match('/[\r\n]/', $next)) return $fallback;
    if (preg_match('#^/(login|register|logout|forgot-password)\.php#', $next)) return $fallback;
    return $next;
}

function login_url(?string $next = null, ?int $addProductId = null): string {
    $q = [];
    if ($next) $q['next'] = safe_next($next);
    if ($addProductId) $q['add'] = $addProductId;
    return '/login.php' . ($q ? '?' . http_build_query($q) : '');
}

// Sends visitors who are not signed in to the login page, then back here afterwards.
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: ' . login_url($_SERVER['REQUEST_URI'] ?? '/')); exit; }
    return $u;
}

function normalize_mobile(string $m): string { return preg_replace('/^(\+?91)/', '', preg_replace('/[\s-]/', '', $m)); }

function password_errors(string $password, string $confirm): array {
    if (strlen($password) < 8)   return ['password' => 'Use at least 8 characters.'];
    if (strlen($password) > 72)  return ['password' => 'Use 72 characters or fewer.'];
    return $password !== $confirm ? ['confirm' => 'Passwords do not match.'] : [];
}

// Returns ['ok'=>true,'user_id'=>..] or ['ok'=>false,'errors'=>[field=>msg]].
function register_user(PDO $pdo, string $name, string $email, string $mobile, string $password, string $confirm): array {
    $errors = [];
    $name = trim($name); $email = strtolower(trim($email)); $mobile = normalize_mobile(trim($mobile));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120)                       $errors['name'] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)   $errors['email'] = 'Enter a valid email address.';
    if (!preg_match('/^[6-9]\d{9}$/', $mobile))                                $errors['mobile'] = 'Enter a 10-digit mobile number.';
    $errors += password_errors($password, $confirm);
    if ($errors) return ['ok' => false, 'errors' => $errors];

    try {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Log in instead.']];
        $pdo->prepare('INSERT INTO users (name, email, mobile, password_hash) VALUES (?,?,?,?)')
            ->execute([$name, $email, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
        return ['ok' => true, 'user_id' => (int)$pdo->lastInsertId()];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') return ['ok' => false, 'errors' => ['email' => 'An account with this email already exists. Log in instead.']];
        error_log('register_user failed: ' . $e->getMessage());
        return ['ok' => false, 'errors' => ['form' => 'We could not create your account. Please try again.']];
    }
}

// Simple brute-force brake: 5 failed tries per session, then a 5-minute wait.
function login_locked_for(): int {
    session_boot();
    $until = (int)($_SESSION['login_lock_until'] ?? 0);
    return max(0, $until - time());
}

function attempt_login(PDO $pdo, string $email, string $password): ?int {
    $email = strtolower(trim($email));
    $st = $pdo->prepare('SELECT id, password_hash, is_active FROM users WHERE email = ?');
    $st->execute([$email]);
    $row = $st->fetch();
    // Verify against a dummy hash when the email is unknown so response time doesn't reveal which emails exist.
    $hash = $row['password_hash'] ?? password_hash('not-a-real-password', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash) && $row && (int)$row['is_active'] === 1;
    if (!$ok) {
        $_SESSION['login_fails'] = (int)($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) { $_SESSION['login_lock_until'] = time() + 300; $_SESSION['login_fails'] = 0; }
        return null;
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    return (int)$row['id'];
}

// Starts the signed-in session and merges any cart from this browser into the account's saved cart.
function login_user(int $userId): void {
    session_boot();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['pw_mark'], $_SESSION['pw_reset'], $_SESSION['login_fails'], $_SESSION['login_lock_until']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    require_once __DIR__ . '/cart.php';
    cart_merge_saved($userId);
}

// After login or sign-up: add the product the shopper clicked "Add to Cart" or the heart on (if any), then go back where they were.
function finish_login(int $userId, ?string $next, $addProductId, string $greeting, ?int $wishProductId = null): void {
    login_user($userId);
    $msg = $greeting;
    $add = filter_var($addProductId, FILTER_VALIDATE_INT);
    if ($add && ($p = find_product($add))) {
        $qty = (int)($_SESSION['pending_qty'][$add] ?? 1);     // the quantity chosen before login (see api/cart.php)
        unset($_SESSION['pending_qty']);
        $_SESSION['cart'][$add] = min(max_qty($p), ($_SESSION['cart'][$add] ?? 0) + $qty);
        cart_save();
        $msg .= ' Item added to your cart.';
    }
    if ($wishProductId && find_product($wishProductId)) {
        require_once __DIR__ . '/wishlist.php';
        if (wishlist_set($userId, $wishProductId, true)) $msg .= ' Item saved to your wishlist.';
    }
    $_SESSION['flash'] = $msg;
    header('Location: ' . safe_next($next));
    exit;
}

function logout_user(): void {
    session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => 'Lax']);
    }
    session_destroy();
}
