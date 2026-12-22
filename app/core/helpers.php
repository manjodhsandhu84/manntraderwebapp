<?php
function session_boot(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n): string {
    $n = (int)round($n); $s = (string)$n;
    if (strlen($s) > 3) { $last = substr($s, -3); $rest = substr($s, 0, -3); $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last; }
    return '₹' . $s;
}
function discount_pct($mrp, $price): int { return $mrp > 0 && $price < $mrp ? (int)round(($mrp - $price) / $mrp * 100) : 0; }
function asset(string $p): string { return (preg_match('#^https?://#', $p) ? $p : '/' . ltrim($p, '/')); }
// A php.ini size such as "12M" in bytes. 0 means no limit.
function ini_bytes(string $key): int {
    $v = trim((string)ini_get($key));
    return (int)$v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($v, -1))] ?? 1);
}
function csrf_token(): string {
    session_boot();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check($t): bool { session_boot(); return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t); }
// Reads one text value from $_GET / $_POST / $_REQUEST. A list sent instead (e.g. ?next[]=x) gives $default,
// so crafted URLs can't crash a page with a TypeError.
function input_str(array $src, string $key, string $default = ''): string {
    $v = $src[$key] ?? $default;
    return is_string($v) ? $v : $default;
}
function cart_count(): int { session_boot(); return array_sum($_SESSION['cart'] ?? []); }
function json_out(array $d, int $code = 200): void { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }

function indian_states(): array {
    return ['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'];
}
