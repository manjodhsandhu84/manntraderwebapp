<?php
// Forgotten password: email a 6-digit code, check it, then set a new password.
// The code only works in the browser that asked for it, for 10 minutes and 5 tries, and is stored only as a hash.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';

const RESET_MINUTES = 10;        // how long a code works, and then how long the customer has to choose the password
const RESET_TRIES = 5;
const RESET_WAIT = 60;           // seconds before another code can be sent
const RESET_PER_EMAIL = 5;       // codes per hour for one email address
const RESET_PER_IP = 20;         // codes per hour from one internet connection

// Starts a reset. Returns an error for the customer, or null. An unknown email looks the same as a known one.
function reset_request(PDO $pdo, string $email): ?string {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return 'Enter a valid email address.';
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $lock = 'reset-' . substr(hash('sha256', $email), 0, 40);                 // two clicks at once count as two
    $st = $pdo->prepare('SELECT GET_LOCK(?, 5)'); $st->execute([$lock]);
    if (!$st->fetchColumn()) return 'Please wait a moment and try again.';
    try {
        $st = $pdo->prepare('SELECT COUNT(*) AS n, COALESCE(MIN(TIMESTAMPDIFF(SECOND, created_at, NOW())), 9999) AS ago FROM password_resets WHERE email = ? AND created_at > NOW() - INTERVAL 1 HOUR');
        $st->execute([$email]); $r = $st->fetch();
        if ((int)$r['ago'] < RESET_WAIT) return 'A code was just sent. Wait ' . max(1, RESET_WAIT - (int)$r['ago']) . ' seconds before asking for another.';
        $st = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR'); $st->execute([$ip]);
        if ((int)$r['n'] >= RESET_PER_EMAIL || (int)$st->fetchColumn() >= RESET_PER_IP) return 'Too many codes were asked for. Please try again in an hour.';

        $st = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? AND is_active = 1'); $st->execute([$email]); $user = $st->fetch();
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pdo->exec('DELETE FROM password_resets WHERE created_at < NOW() - INTERVAL 2 DAY');
        $pdo->prepare('INSERT INTO password_resets (user_id, email, ip, token_hash, expires_at) VALUES (?,?,?,?, NOW() + INTERVAL ' . RESET_MINUTES . ' MINUTE)')
            ->execute([$user['id'] ?? null, $email, $ip, password_hash($code, PASSWORD_DEFAULT)]);
        $id = (int)$pdo->lastInsertId();
    } finally { $pdo->prepare('DO RELEASE_LOCK(?)')->execute([$lock]); }

    if ($user) {
        [$text, $html] = mail_body($user['name'], 'Use this code to choose a new password:', $code, [
            'It works for ' . RESET_MINUTES . ' minutes. If you asked more than once, use the newest code.',
            'Never share this code. Our staff will not ask you for it. If you did not ask for it, ignore this email and your password stays the same.']);
        if ($err = send_mail($user['email'], $user['name'], 'Your code to reset your password', $text, $html)) {
            error_log('password reset email failed: ' . $err);
            $pdo->prepare('DELETE FROM password_resets WHERE id = ?')->execute([$id]);   // so the customer can try again straight away
            return 'We could not send the email. Please try again in a few minutes, or call us on ' . store_phone() . '.';
        }
    }
    $_SESSION['pw_reset'] = ['id' => $id, 'email' => $email, 'ok_until' => 0];
    return null;
}

// Checks the typed code. Returns an error for the customer, or null.
function reset_check_code(PDO $pdo, string $typed): ?string {
    $id = (int)($_SESSION['pw_reset']['id'] ?? 0); $typed = preg_replace('/\D/', '', $typed);
    if (strlen($typed) !== 6) return 'Enter the 6-digit code from the email.';
    // Counts the try first, so guesses sent at the same time can't go over the limit
    $st = $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ? AND attempts < ' . RESET_TRIES . ' AND used_at IS NULL AND expires_at > NOW()');
    $st->execute([$id]);
    if (!$st->rowCount()) return 'This code no longer works. Ask for a new one below.';
    $st = $pdo->prepare('SELECT user_id, token_hash, attempts FROM password_resets WHERE id = ?'); $st->execute([$id]); $r = $st->fetch();
    if ($r && password_verify($typed, $r['token_hash']) && $r['user_id']) {
        session_regenerate_id(true);
        $_SESSION['pw_reset']['ok_until'] = time() + RESET_MINUTES * 60;
        return null;
    }
    $left = RESET_TRIES - (int)($r['attempts'] ?? RESET_TRIES);
    return $left > 0 ? "That code is not right. You have $left " . ($left === 1 ? 'try' : 'tries') . ' left.' : 'That code is not right. Ask for a new one below.';
}

function reset_verified(): bool { return (int)($_SESSION['pw_reset']['ok_until'] ?? 0) > time(); }

// Saves the new password and signs the customer out everywhere else. False if the code was already used.
function reset_save(PDO $pdo, string $password): bool {
    if (!reset_verified()) return false;
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT u.id, u.name, u.email FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.id = ? AND r.used_at IS NULL AND u.is_active = 1 FOR UPDATE');
        $st->execute([(int)$_SESSION['pw_reset']['id']]); $user = $st->fetch();
        if (!$user) { $pdo->rollBack(); return false; }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$user['id']]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    unset($_SESSION['pw_reset'], $_SESSION['login_fails'], $_SESSION['login_lock_until']);
    [$text, $html] = mail_body($user['name'], 'The password for your account was just changed.', null, ['If this was you, there is nothing to do. If it was not, call us straight away.']);
    if ($err = send_mail($user['email'], $user['name'], 'Your password was changed', $text, $html)) error_log('password changed email failed: ' . $err);
    return true;
}
