<?php
date_default_timezone_set('Asia/Kolkata');
// Loads .env (if present) and exposes config values via cfg().
function cfg(string $key, $default = null) {
    static $env = null;
    if ($env === null) {
        $env = [];
        $file = dirname(__DIR__, 2) . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if ($line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $env[trim($k)] = trim($v, " \t\"'");
            }
        }
    }
    return $env[$key] ?? $default;
}

// Store contact details, shown across the site. Set STORE_PHONE, STORE_EMAIL and STORE_ADDRESS in .env to change them.
function store_phone(): string { return (string)cfg('STORE_PHONE', '+91 90414 65369'); }
function store_email(): string { return (string)cfg('STORE_EMAIL', 'mann.traders@yahoo.com'); }
function store_address(): string { return (string)cfg('STORE_ADDRESS', 'Mann Traders, Dharampura Bazar, Patiala, Punjab 147001'); }
function store_map_url(): string { return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(store_address()); }
