<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/banners.php';
require_once __DIR__ . '/../app/core/settings.php';

$products = catalog_products();
$banners  = !shows('banners_area') ? [] : array_values(array_filter(banners_active(), fn($b) => (int)$b['id'] !== 0 || shows('banners_builtin')));     // id 0 is the built-in banner
$textSlides = !$banners && shows('banners_area') && shows('banners_builtin');
$cats     = catalog_categories();
$used     = [];
$deals       = !shows('deals_section') ? [] : pick($products, fn($a, $b) => discount_pct($b['mrp'], $b['price']) <=> discount_pct($a['mrp'], $a['price']), 4, $used);   // when hidden, these products stay free for the sections below
$bestSellers = pick($products, fn($a, $b) => $b['sales'] <=> $a['sales'], 4, $used);
$latest      = pick($products, fn($a, $b) => strcmp($b['created_at'], $a['created_at']), 4, $used);
$recommended = pick($products, fn($a, $b) => [$b['featured'], $b['rating']] <=> [$a['featured'], $a['rating']], 4, $used);
$brands = array_values(array_unique(array_column($products, 'brand'))); sort($brands);
$testimonials = catalog_testimonials();
$maxOff = max(array_map(fn($p) => discount_pct($p['mrp'], $p['price']), $products));

$slides = [
  ['title' => 'Beat the heat with 5 Star inverter ACs', 'text' => 'Save up to ' . $maxOff . '% on Voltas, Daikin, LG and Samsung.' . (shows('ac_installation') ? ' Free standard installation included.' : ''), 'cta' => 'Shop Air Conditioners', 'href' => '/products.php?category=air-conditioners', 'img' => '/assets/img/ac.png', 'icon' => 'ac_unit'],
  ['title' => 'Big screens, small prices', 'text' => '4K Smart LED TVs from Sony, LG and Samsung' . (shows('emi_badges') ? ' with No-Cost EMI.' : '.'), 'cta' => 'Shop LED TVs', 'href' => '/products.php?category=led-tvs', 'img' => null, 'icon' => 'tv'],
  ['title' => 'Keep it fresh with new refrigerators', 'text' => 'Frost-free and direct-cool models, delivered and set up by our own team.', 'cta' => 'Shop Refrigerators', 'href' => '/products.php?category=refrigerators', 'img' => null, 'icon' => 'kitchen'],
];
// Text for the boxes comes from SETTING_SWITCHES, so the admin sees the same words.
$trust = [];
foreach (['box_delivery' => 'local_shipping', 'box_warranty' => 'verified_user', 'box_emi' => 'credit_score', 'box_support' => 'support_agent'] as $k => $ic)
    if (shows($k)) $trust[] = [$ic, ...SETTING_SWITCHES['Homepage boxes'][$k]];
$promos = [];
foreach (['promo_installation' => ['/products.php?category=air-conditioners', 'construction', 'bg-light-secondary-container text-light-on-secondary-container'], 'promo_emi' => ['/products.php', 'credit_score', 'bg-light-primary-container text-light-on-primary-container']] as $k => $p)
    if (shows($k)) $promos[] = [...$p, ...SETTING_SWITCHES['Homepage large cards'][$k]];

$pageTitle = 'Mann Traders: ACs, Refrigerators, TVs & Kitchen Appliances';
include __DIR__ . '/../views/partials/header.php';

function section_head(string $title, string $sub, string $href = '', string $id = ''): void { ?>
  <div <?= $id ? 'id="' . e($id) . '"' : '' ?> class="flex items-end justify-between gap-gutter-md mb-gutter-md scroll-mt-32">
    <div><h2 class="font-headline text-headline-md md:text-headline-lg"><?= e($title) ?></h2><p class="font-body text-body-sm text-light-on-surface-variant"><?= e($sub) ?></p></div>
    <?php if ($href): ?><a href="<?= e($href) ?>" class="font-label text-label-lg text-light-primary hover:underline whitespace-nowrap">View all</a><?php endif; ?>
  </div>
<?php } ?>

<main class="flex-1">
  <!-- Banner slider (managed in Admin > Banners). The text slides below show only if every banner is hidden. Both can be switched off in Admin > Settings. -->
  <?php if ($banners): include __DIR__ . '/../views/partials/hero-banners.php'; elseif (!$textSlides): ?>
  <h1 class="sr-only">Mann Traders: home appliances and electronics</h1>
  <?php else: ?>
  <!-- Hero -->
  <section aria-label="Featured offers" class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin pt-gutter-lg">
    <div class="relative rounded-lg overflow-hidden bg-light-primary text-light-on-primary">
      <?php foreach ($slides as $i => $s): ?>
        <div class="hero-slide grid-cols-1 md:grid-cols-2 items-center gap-gutter-lg p-gutter-lg md:p-gutter-xl min-h-[340px]">
          <div class="flex flex-col items-start gap-gutter-md">
            <span class="px-3 py-1 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-md">Season sale</span>
            <h1 class="font-headline text-display-lg-mobile md:text-display-lg"><?= e($s['title']) ?></h1>
            <p class="font-body text-body-lg text-light-primary-container max-w-md"><?= e($s['text']) ?></p>
            <div class="flex flex-wrap gap-gutter-sm">
              <a href="<?= e($s['href']) ?>" class="px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90"><?= e($s['cta']) ?></a>
              <?php if ($deals): ?><a href="#deals-of-the-day" class="px-gutter-lg py-3 rounded border border-light-on-primary/40 font-headline text-label-lg hover:bg-white/10">See today's deals</a><?php endif; ?>
            </div>
          </div>
          <div class="hidden md:flex items-center justify-center h-72 rounded-md bg-light-surface-container-lowest">
            <?php if ($s['img']): ?><img src="<?= e($s['img']) ?>" alt="" class="h-full w-full object-contain p-gutter-md" <?= $i ? 'loading="lazy"' : '' ?>>
            <?php else: ?><span class="material-symbols-outlined text-light-primary-container" style="font-size:140px"><?= e($s['icon']) ?></span><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-2">
        <?php foreach ($slides as $i => $s): ?><button type="button" data-hero-dot aria-label="Show offer <?= $i + 1 ?>" class="w-2.5 h-2.5 rounded-full bg-light-outline-variant"></button><?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Trust strip (Admin > Settings) -->
  <?php if ($trust): ?>
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-gutter-lg">
    <ul class="grid gap-gutter-md <?= [1 => 'grid-cols-1', 2 => 'grid-cols-2', 3 => 'grid-cols-1 sm:grid-cols-3', 4 => 'grid-cols-2 lg:grid-cols-4'][count($trust)] ?>">
      <?php foreach ($trust as [$ic, $t, $d]): ?>
        <li class="flex items-center gap-gutter-sm bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md">
          <span class="material-symbols-outlined text-headline-md text-light-primary"><?= $ic ?></span>
          <div><p class="font-headline text-label-lg"><?= e($t) ?></p><p class="font-body text-body-sm text-light-on-surface-variant"><?= e($d) ?></p></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <!-- Categories -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('Shop by category', 'Find the right appliance for every room'); ?>
    <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-gutter-md">
      <?php foreach (array_slice($cats, 0, 12) as $c): ?>
        <li><a href="/products.php?category=<?= e($c['slug']) ?>" class="flex flex-col items-center gap-gutter-sm text-center bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md hover:border-light-primary h-full">
          <span class="w-16 h-16 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center"><span class="material-symbols-outlined text-headline-lg"><?= e($c['icon'] ?: 'devices') ?></span></span>
          <span class="font-headline text-label-lg"><?= e($c['name']) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- Deals of the day (Admin > Settings) -->
  <?php if ($deals): ?>
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <div class="flex flex-wrap items-center gap-gutter-md mb-gutter-md scroll-mt-32" id="deals-of-the-day">
      <h2 class="font-headline text-headline-md md:text-headline-lg">Deals of the day</h2>
      <?php if (shows('deals_timer')): ?><span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-md">
        <span class="material-symbols-outlined text-body-lg">timer</span>Ends in <span id="deal-countdown" class="tabular-nums">--:--:--</span></span><?php endif; ?>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($deals as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div>
  </section>
  <?php endif; ?>

  <!-- Promo cards (Admin > Settings) -->
  <?php if ($promos): ?>
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section grid <?= count($promos) > 1 ? 'md:grid-cols-2' : '' ?> gap-gutter-md">
    <?php foreach ($promos as [$href, $ic, $cls, $t, $d]): ?>
    <a href="<?= $href ?>" class="flex items-center justify-between gap-gutter-md rounded-lg <?= $cls ?> p-gutter-lg hover:opacity-95">
      <div><p class="font-headline text-headline-md"><?= e($t) ?></p><p class="font-body text-body-md mt-1"><?= e($d) ?></p></div>
      <span class="material-symbols-outlined text-display-lg shrink-0"><?= $ic ?></span></a>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <!-- Best sellers -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('Best sellers', 'What our customers buy most', '/products.php?sort=popularity'); ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($bestSellers as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div>
  </section>

  <!-- Latest arrivals -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('Latest arrivals', 'New models just in store', '/products.php?sort=newest'); ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($latest as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div>
  </section>

  <!-- Brands -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('Shop by brand', 'Authorised products from brands you know'); ?>
    <ul class="flex flex-wrap gap-gutter-sm">
      <?php foreach ($brands as $b): ?><li><a href="/products.php?brand=<?= e(strtolower($b)) ?>" class="inline-block px-gutter-lg py-3 rounded-full bg-light-surface-container-lowest border border-light-outline-variant font-headline text-label-lg hover:border-light-primary hover:text-light-primary"><?= e($b) ?></a></li><?php endforeach; ?>
    </ul>
  </section>

  <!-- Recommended -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('Recommended for you', 'Highly rated picks across categories', '/products.php'); ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($recommended as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div>
  </section>

  <!-- Testimonials -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <?php section_head('What customers say', 'Reviews from families we have served'); ?>
    <div class="grid md:grid-cols-3 gap-gutter-md">
      <?php foreach (array_slice($testimonials, 0, 3) as $t): ?>
        <figure class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-lg flex flex-col gap-gutter-sm">
          <span class="inline-flex w-fit items-center px-2 py-0.5 rounded-sm bg-success text-on-success font-label text-label-sm tabular-nums"><?= (int)$t['rating'] ?> ★</span>
          <blockquote class="font-body text-body-lg"><?= e($t['message']) ?></blockquote>
          <figcaption class="font-label text-label-md text-light-on-surface-variant mt-auto"><?= e($t['name']) ?><?= !empty($t['city']) ? ', ' . e($t['city']) : '' ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Visit store -->
  <section id="visit-store" class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section scroll-mt-32">
    <div class="grid md:grid-cols-2 gap-gutter-lg bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-gutter-lg">
      <div class="flex flex-col gap-gutter-sm">
        <h2 class="font-headline text-headline-md md:text-headline-lg">Visit our store</h2>
        <p class="font-body text-body-lg text-light-on-surface-variant">See products in person, compare models and get advice from our team.</p>
        <p class="font-body text-body-md flex gap-2"><span class="material-symbols-outlined text-light-primary">location_on</span><span><?= e(store_address()) ?><br><a href="<?= e(store_map_url()) ?>" target="_blank" rel="noopener" class="font-semibold text-light-primary hover:underline">Get directions</a></span></p>
        <p class="font-body text-body-md flex gap-2"><span class="material-symbols-outlined text-light-primary">schedule</span>Open every day, 10 am to 8 pm (edit hours)</p>
        <p class="font-body text-body-md flex gap-2 tabular-nums"><span class="material-symbols-outlined text-light-primary">call</span><a href="tel:<?= e(preg_replace('/[^+\d]/', '', store_phone())) ?>" class="hover:underline"><?= e(store_phone()) ?></a></p>
      </div>
      <div class="rounded-md bg-light-primary-container text-light-on-primary-container flex items-center justify-center min-h-[200px]"><span class="material-symbols-outlined" style="font-size:96px">storefront</span></div>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin mt-section">
    <div class="rounded-lg bg-light-primary text-light-on-primary p-gutter-lg md:p-gutter-xl grid md:grid-cols-2 gap-gutter-lg items-center">
      <div><h2 class="font-headline text-headline-md md:text-headline-lg">Get offers before everyone else</h2>
        <p class="font-body text-body-md text-light-primary-container mt-1">Sale dates and new arrivals, sent only when there is something worth knowing.</p></div>
      <form id="newsletter-form" class="flex flex-col gap-gutter-sm" novalidate>
        <div class="flex flex-col sm:flex-row gap-gutter-sm">
          <label class="flex-1"><span class="sr-only">Email address</span>
            <input type="email" name="email" required placeholder="you@example.com" class="w-full rounded border-0 bg-light-surface-container-lowest text-light-on-surface px-gutter-md py-3 focus:ring-2 focus:ring-light-secondary"></label>
          <button type="submit" class="px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Subscribe</button>
        </div>
        <p id="newsletter-msg" role="status" class="font-body text-body-sm min-h-[1.25rem]"></p>
      </form>
    </div>
  </section>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
