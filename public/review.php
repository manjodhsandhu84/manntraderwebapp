<?php
// Saves a customer's review, then returns to the product page.
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/auth.php';
require_once __DIR__ . '/../app/core/reviews.php';
session_boot();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /'); exit; }
$slug = input_str($_POST, 'slug');
$back = '/product.php?slug=' . urlencode($slug);
$user = current_user();
if (!$user) { header('Location: ' . login_url($back)); exit; }
$d = product_detail($slug);
if (!$d) { header('Location: /products.php'); exit; }
if (!csrf_check($_POST['csrf'] ?? null)) $msg = 'Your session expired. Please try again.';
else {
    $mine = review_mine((int)$user['id'], (int)$d['id']);
    try {
        $msg = review_save((int)$user['id'], (int)$d['id'], (int)input_str($_POST, 'rating'), trim(input_str($_POST, 'title')), trim(input_str($_POST, 'comment')));
        if ($msg === null) {
            if ($mine && $mine['is_approved']) review_sync(db(), (int)$d['id']);    // the old version is hidden until checked again
            $msg = 'Thank you! Your review will appear once our team has checked it.';
        }
    } catch (Throwable $e) { error_log('review failed: ' . $e->getMessage()); $msg = 'We could not save your review. Please try again.'; }
}
$_SESSION['flash'] = $msg;
header('Location: ' . $back . '#reviews', true, 303);
