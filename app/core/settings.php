<?php
// Store settings changed in Admin > Settings (settings table). Until one is saved, its default below is used.
require_once __DIR__ . '/catalog.php';

// Everything that can be ticked on or off, as shown in Admin > Settings: section => [key => [label, note]].
const SETTING_SWITCHES = [
    'Top bar' => [
        'announcement_on'   => ['Show the blue bar at the top of the store', 'Unticking this hides the message and both links below.'],
        'bar_track_order'   => ['Track Order link in the bar', ''],
        'bar_store_locator' => ['Store Locator link in the bar', ''],
    ],
    'Homepage banners' => [
        'banners_area'    => ['Show banners at the top of the homepage', 'Add, change or hide single banners in Admin > Banners.'],
        'banners_builtin' => ['Use the built-in banner and text slides when none of yours are showing', 'Untick to show only your own banners.'],
    ],
    'Offers' => [
        'menu_offers'   => ['Offers button in the menu', 'Opens Deals of the day on the homepage, so it also hides when that section is hidden.'],
        'deals_section' => ['Deals of the day on the homepage', 'The 4 products with the biggest discount.'],
        'deals_timer'   => ['"Ends in" countdown', 'It restarts every midnight and does not change any price.'],
    ],
    'Homepage boxes' => [
        'box_delivery' => ['Free delivery & installation', 'On orders above ₹10,000'],
        'box_warranty' => ['Genuine brand warranty', 'Authorised dealer products'],
        'box_emi'      => ['No-Cost EMI', 'On selected cards and models'],
        'box_support'  => ['Local service support', 'Call or WhatsApp us'],
    ],
    'Homepage large cards' => [
        'promo_installation' => ['Free standard installation', 'On every split AC, delivered and fitted by our team.'],
        'promo_emi'          => ['No-Cost EMI', 'Split big purchases into easy monthly payments.'],
    ],
    'Other pages' => [
        'emi_prices'      => ['Monthly EMI price on products', '"EMI from ₹3,624/month" on product cards and the product page.'],
        'emi_badges'      => ['No-Cost EMI in the footer and at checkout', 'EMI cannot be paid at checkout yet, where it says "Coming soon".'],
        'ac_installation' => ['"Free standard installation included" on the Air Conditioners page', ''],
    ],
];
const SETTING_DEFAULTS = ['announcement_text' => 'Free delivery & installation on orders above ₹10,000 | EMI available'];

// Whether a switch is ticked. Everything is on until someone unticks it.
function shows(string $key): bool { return setting($key) !== '0'; }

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
