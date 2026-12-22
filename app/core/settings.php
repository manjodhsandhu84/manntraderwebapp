<?php
// Store settings changed in Admin > Settings (settings table). Until one is saved, its default below is used.
require_once __DIR__ . '/catalog.php';

const SETTING_DEFAULTS = [
    'announcement_on'   => '1',
    'announcement_text' => 'Free delivery & installation on orders above ₹10,000 | EMI available',
];

function setting(string $key): string {
    static $all = null;
    if ($all === null) {
        $all = [];
        if ($pdo = db()) {
            try { $all = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); }
            catch (Throwable $e) { error_log('settings failed: ' . $e->getMessage()); }
        }
    }
    return (string)($all[$key] ?? SETTING_DEFAULTS[$key] ?? '');
}

function settings_save(PDO $pdo, array $values): void {
    $st = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $pdo->beginTransaction();
    try { foreach ($values as $k => $v) $st->execute([$k, $v]); $pdo->commit(); }
    catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
