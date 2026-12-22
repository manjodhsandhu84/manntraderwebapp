<?php
require_once __DIR__ . '/../../app/core/helpers.php';
require_once __DIR__ . '/../../app/core/catalog.php';
require_once __DIR__ . '/../../app/core/auth.php';
require_once __DIR__ . '/../../app/core/settings.php';
session_boot();
$user = current_user();
$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$here = safe_next($_SERVER['REQUEST_URI'] ?? '/');
$cats = catalog_categories();
$phone = store_phone();
$count = $user ? cart_count() : 0;
$pageTitle = $pageTitle ?? 'Mann Traders: Your Trusted Electronics Partner';
$activeCat = $activeCat ?? '';
$searchValue = $searchValue ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Air conditioners, refrigerators, LED TVs, microwave ovens and kitchen appliances from top brands, delivered from our store in Patiala.">
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script src="/assets/js/tailwind-config.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Commissioner:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
<div class="min-h-screen flex flex-col">
<?php if (empty($focusedHeader)) include __DIR__ . '/site-header.php'; else include __DIR__ . '/checkout-header.php'; ?>
