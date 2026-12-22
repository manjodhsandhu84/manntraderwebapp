<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/cart.php';
require_once __DIR__ . '/../app/core/wishlist.php';
require_once __DIR__ . '/../app/core/reviews.php';
session_boot();

$d = product_detail(input_str($_GET, 'slug'));
if (!$d) http_response_code(404);
$similar = $d ? array_slice(array_values(array_filter(catalog_products(), fn($x) => $x['category_slug'] === $d['category_slug'] && (int)$x['id'] !== (int)$d['id'])), 0, 3) : [];

$pageTitle = ($d['name'] ?? 'Product not found') . ' | Mann Traders';
$activeCat = $d['category_slug'] ?? '';
include __DIR__ . '/../views/partials/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-lg';
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
<?php if (!$d): ?>
  <div class="<?= $card ?> text-center">
    <h1 class="font-headline text-headline-md">We couldn't find that product</h1>
    <p class="text-light-on-surface-variant mt-1">It may no longer be sold.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Browse products</a>
  </div>
<?php else:
  $id = (int)$d['id']; $off = discount_pct($d['mrp'], $d['price']); $photos = array_values($d['images']);
  $stock = $d['stock'] ?? null;                       // null: sample data, which has no stock numbers
  $inStock = $stock === null || $stock > 0; $low = $stock !== null && $stock <= $d['low_stock'];
  $isSaved = in_array($id, wishlist_ids(), true);
  // Some specification rows are shown in their own place instead of the table: the group "Offers", and installation charges.
  $offers = []; $install = ''; $coverage = ''; $specs = []; $last = [];
  foreach ($d['specs'] as $g => $rows) {
      $isOffer = strcasecmp(trim($g), 'Offers') === 0;
      foreach ($rows as $r) {
          if ($isOffer) { $offers[] = $r; continue; }
          if (strcasecmp($r[0], 'Installation charges') === 0) { $install = $r[1]; continue; }
          if (strcasecmp($r[0], 'Coverage area') === 0) $coverage = $r[1];
          if (strcasecmp(trim($g), 'Additional information') === 0) $last[] = $r; else $specs[$g][] = $r;
      }
  }
  if ($last) $specs['Additional information'] = $last;
  $short = fn(string $v) => trim(preg_replace('/\s*\(.*\)$/', '', $v));      // "1.5 Ton (Medium Room)" -> "1.5 Ton"
  $options = product_options($d);
  $facts = [];                                                                 // small tiles that fill the photo row
  foreach ($d['attrs'] as $vals) $facts[] = $short($vals[0]);
  $facts = array_slice($facts, 0, max(0, 4 - max(1, count($photos))));
  $sum = reviews_summary($id); ?>
  <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-gutter-xs text-body-sm text-light-on-surface-variant mb-gutter-md">
    <a href="/" class="hover:text-light-primary">Home</a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <a href="/products.php?category=<?= e($d['category_slug']) ?>" class="hover:text-light-primary"><?= e($d['category']) ?></a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <span class="text-light-on-surface font-semibold" aria-current="page"><?= e($d['name']) ?></span>
  </nav>


  <!-- Photos and buying details -->
  <section class="bg-light-surface-container-lowest rounded-lg border border-light-outline-variant p-gutter-md md:p-gutter-xl shadow-sm grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start">
    <div class="lg:col-span-5 lg:sticky lg:top-36 lg:z-20 flex flex-col gap-gutter-md min-w-0" data-gallery>
      <div class="relative bg-light-surface-container-low rounded-md p-gutter-lg h-80 sm:h-96 border border-light-outline-variant flex items-center justify-center overflow-hidden">
        <?php if ($off): ?><span class="absolute top-3 left-3 z-10 px-3 py-1 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-sm tabular-nums"><?= $off ?>% OFF</span><?php endif; ?>
        <?php $round = 'w-10 h-10 rounded-full bg-light-surface-container-lowest border border-light-outline-variant flex items-center justify-center text-light-on-surface-variant'; ?>
        <div class="absolute top-3 right-3 z-10 flex flex-col gap-gutter-sm">
          <?php if ($inStock): ?><button type="button" data-wishlist="<?= $id ?>" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="Save to wishlist" class="<?= $round ?> hover:text-light-secondary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">favorite</span></button><?php endif; ?>
          <button type="button" data-share="<?= e($d['name']) ?>" aria-label="Share this product" class="<?= $round ?> hover:text-light-primary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">share</span></button>
        </div>
        <?php if ($photos): ?><button type="button" data-zoom-open aria-haspopup="dialog" class="relative block w-full h-full cursor-zoom-in" aria-label="Enlarge photo of <?= e($d['name']) ?>"><img data-main-photo src="<?= e(asset($photos[0])) ?>" alt="" class="w-full h-full object-contain"><span data-zoom-lens hidden class="zoom-lens"></span></button>
        <?php else: ?><span class="material-symbols-outlined text-light-outline-variant" style="font-size:160px" aria-hidden="true"><?= e(category_icon($d['category_slug'])) ?></span><?php endif; ?>
      </div>
      <?php if ($photos): ?><div data-zoom-pane hidden class="zoom-pane" aria-hidden="true"></div><?php endif; ?>
      <?php if (count($photos) > 1 || $facts): ?>
      <div class="grid grid-cols-4 gap-gutter-sm">
        <?php if ($photos): foreach ($photos as $n => $src): ?><button type="button" data-photo="<?= e(asset($src)) ?>" aria-pressed="<?= $n ? 'false' : 'true' ?>" aria-label="Show photo <?= $n + 1 ?> of <?= count($photos) ?>" class="h-20 rounded bg-light-surface-container-low overflow-hidden"><img src="<?= e(asset($src)) ?>" alt="" class="w-full h-full object-contain p-2"></button><?php endforeach; endif; ?>
        <?php foreach ($facts as $f): ?><div class="h-20 rounded border border-light-outline-variant bg-light-surface-container-low p-2 flex flex-col items-center justify-center text-center text-light-primary overflow-hidden"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true"><?= stripos($f, 'star') !== false ? 'energy_savings_leaf' : e(category_icon($d['category_slug'])) ?></span><span class="font-label text-label-sm"><?= e($f) ?></span></div><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if ($photos): ?><p class="text-center font-body text-body-sm text-light-on-surface-variant" aria-hidden="true"><span class="zoom-hint-mouse">Move over the photo to zoom. Click to enlarge.</span><span class="zoom-hint-touch">Tap the photo to zoom.</span></p><?php endif; ?>
    </div>

    <div class="lg:col-span-7 flex flex-col gap-gutter-md min-w-0">
      <div class="flex flex-col gap-gutter-xs">
        <p class="font-label text-label-md text-light-primary uppercase"><a href="/products.php?brand=<?= e(slugify($d['brand'])) ?>" class="hover:underline"><?= e($d['brand']) ?></a> • Model: <?= e($d['model']) ?></p>
        <h1 class="font-headline text-headline-md md:text-headline-lg text-balance" style="overflow-wrap:anywhere"><?= e($d['name']) ?></h1>
        <div class="flex flex-wrap items-center gap-gutter-sm pt-1">
          <?php if ($d['reviews'] > 0): ?><a href="#reviews" class="inline-flex items-center gap-gutter-sm hover:underline"><span class="px-2.5 py-0.5 rounded-sm bg-success text-on-success font-label text-label-md tabular-nums"><?= number_format((float)$d['rating'], 1) ?> ★</span><span class="font-body text-body-md text-light-on-surface-variant tabular-nums"><?= number_format((int)$d['reviews']) ?> <?= (int)$d['reviews'] === 1 ? 'Rating' : 'Ratings' ?></span></a><?php endif; ?>
          <span class="px-2.5 py-0.5 rounded-full font-label text-label-sm <?= !$inStock ? 'bg-light-error-container text-light-on-error-container' : ($low ? 'bg-light-secondary-container text-light-on-secondary-container' : 'bg-light-primary-container text-light-on-primary-container') ?>"><?= !$inStock ? 'Out of Stock' : ($low ? 'Only ' . (int)$stock . ' left' : 'In Stock') ?></span>
        </div>
      </div>
      <?php if (!empty($d['short_description'])): ?><p class="font-body text-body-md text-light-on-surface-variant"><?= e($d['short_description']) ?></p><?php endif; ?>

      <?php if ($options): ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
        <?php foreach ($options as $attr => $opts): $own = ''; ?>
        <div class="flex flex-col gap-gutter-xs"><p class="font-label text-label-md"><?= count($opts) > 1 ? 'Select ' : '' ?><?= e($attr) ?></p>
          <div class="flex flex-wrap gap-gutter-xs"><?php foreach ($opts as $label => $slug): ?><?php if ($slug === null): $own = $label; ?><span aria-current="true" class="px-3 py-2 rounded border-2 border-light-primary bg-light-primary-container/30 font-label text-label-md text-light-primary"><?= e($short($label)) ?></span><?php else: ?><a href="/product.php?slug=<?= e(urlencode($slug)) ?>" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md hover:border-light-primary"><?= e($short($label)) ?></a><?php endif; ?><?php endforeach; ?></div>
          <?php $isSize = stripos($attr, 'capacity') !== false; $note = $isSize && $coverage !== '' ? 'Recommended for ' . $coverage : (preg_match('/\((.+)\)$/', $own, $m) ? 'Recommended for: ' . $m[1] : ''); if ($note): ?><p class="font-body text-body-sm text-light-on-surface-variant"><?= e($note) ?></p><?php endif; ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="bg-light-surface-container-low rounded-md p-gutter-md border border-light-outline-variant flex flex-col gap-gutter-xs">
        <p class="flex flex-wrap items-baseline gap-x-gutter-md gap-y-1"><span class="font-headline text-display-lg-mobile tabular-nums"><?= money($d['price']) ?></span>
          <?php if ($off): ?><span class="font-body text-body-lg text-light-on-surface-variant line-through tabular-nums"><span class="sr-only">MRP </span><?= money($d['mrp']) ?></span><span class="font-label text-label-md text-success tabular-nums">You save <?= money($d['mrp'] - $d['price']) ?> (<?= $off ?>%)</span><?php endif; ?></p>
        <p class="font-body text-body-sm text-light-on-surface-variant">Inclusive of all taxes</p>
        <?php if (shows('emi_prices')): ?><p class="flex items-center gap-gutter-sm pt-1 font-label text-label-md text-light-primary tabular-nums"><span class="material-symbols-outlined text-body-lg" aria-hidden="true">credit_card</span>EMI from <?= money($d['price'] / 12) ?>/month</p><?php endif; ?>
      </div>

      <?php if ($offers): ?>
      <div class="flex flex-col gap-gutter-xs"><h2 class="font-headline text-label-lg">Available Offers</h2>
        <ul class="flex flex-col gap-gutter-xs font-body text-body-sm text-light-on-surface-variant"><?php foreach ($offers as [$k, $val]): ?><li class="flex items-start gap-gutter-xs"><span class="material-symbols-outlined text-light-secondary text-body-lg shrink-0" aria-hidden="true">local_offer</span><span class="min-w-0" style="overflow-wrap:anywhere"><strong class="text-light-on-surface"><?= e($k) ?>:</strong> <?= e($val) ?></span></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <?php if ($inStock): ?>
      <form class="flex flex-col gap-gutter-xs" data-pincode-form novalidate><label for="pincode" class="font-headline text-label-lg">Check Delivery</label>
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <input id="pincode" type="text" inputmode="numeric" autocomplete="postal-code" maxlength="6" placeholder="Enter 6-digit pincode" class="w-48 rounded border border-light-outline-variant bg-light-surface-container-lowest px-gutter-md py-2 text-body-md tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <button class="px-gutter-md py-2 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container">Check</button></div>
        <p data-pincode-msg role="status" class="font-body text-body-sm text-light-on-surface-variant flex items-start gap-1"><?= e($d['delivery_info'] ?? '') ?></p></form>
      <?php endif; ?>

      <?php $tiles = array_filter([['verified_user', 'Warranty', (string)($d['warranty_info'] ?? '')], ['build', 'Installation', $install], ['storefront', 'Local Support', 'Mann Traders Care']], fn($t) => $t[2] !== ''); ?>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-gutter-sm">
        <?php foreach ($tiles as [$ic, $label, $txt]): ?><div class="flex items-center gap-gutter-sm p-3 rounded bg-light-surface-container-low border border-light-outline-variant min-w-0"><span class="material-symbols-outlined text-light-primary text-headline-sm shrink-0" aria-hidden="true"><?= $ic ?></span><div class="min-w-0"><p class="font-label text-label-md"><?= $label ?></p><p class="font-body text-body-sm text-light-on-surface-variant" style="overflow-wrap:anywhere"><?= e($txt) ?></p></div></div><?php endforeach; ?>
      </div>

      <?php if ($inStock): $act = 'inline-flex items-center justify-center gap-gutter-sm px-gutter-lg py-3.5 rounded font-headline text-label-lg hover:opacity-90 disabled:opacity-50'; ?>
        <label class="self-start inline-flex items-center gap-gutter-sm"><span class="font-label text-label-md">Quantity</span>
          <select id="qty" autocomplete="off" class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-2 pl-3 pr-8 text-body-md tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary"><?php for ($n = 1; $n <= max_qty($d); $n++): ?><option value="<?= $n ?>"><?= $n ?></option><?php endfor; ?></select></label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-md">
          <button type="button" data-add-to-cart="<?= $id ?>" data-qty-from="qty" class="<?= $act ?> bg-light-secondary text-light-on-secondary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">shopping_cart</span>Add to Cart</button>
          <button type="button" data-add-to-cart="<?= $id ?>" data-qty-from="qty" data-buy-now class="<?= $act ?> bg-light-primary text-light-on-primary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">bolt</span>Buy Now</button>
        </div>
      <?php else: ?>
        <p class="rounded-md bg-light-error-container text-light-on-error-container px-gutter-md py-3 font-body text-body-md"><strong>Out of stock.</strong> Call us on <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="font-semibold underline"><?= e($phone) ?></a> to ask when it will be back.</p>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($photos): $vb = 'viewer-btn text-light-primary'; ?>
  <dialog data-viewer class="viewer" aria-label="Photos of <?= e($d['name']) ?>">
    <div data-stage class="viewer-stage"><img alt="<?= e($d['name']) ?>" draggable="false"></div>
    <div class="absolute top-3 right-3 flex gap-gutter-sm">
      <button type="button" data-viewer-zoom="0.667" aria-label="Zoom out" class="<?= $vb ?>"><span class="material-symbols-outlined" aria-hidden="true">zoom_out</span></button>
      <button type="button" data-viewer-zoom="1.5" aria-label="Zoom in" class="<?= $vb ?>"><span class="material-symbols-outlined" aria-hidden="true">zoom_in</span></button>
      <button type="button" data-viewer-close autofocus aria-label="Close" class="<?= $vb ?>"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
    </div>
    <?php if (count($photos) > 1): ?>
      <p data-viewer-count aria-live="polite" class="absolute top-4 left-4 px-3 py-1.5 rounded-full bg-light-surface-container font-label text-label-lg tabular-nums"></p>
      <button type="button" data-viewer-step="-1" aria-label="Previous photo" class="<?= $vb ?> absolute left-3 top-1/2 -translate-y-1/2"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span></button>
      <button type="button" data-viewer-step="1" aria-label="Next photo" class="<?= $vb ?> absolute right-3 top-1/2 -translate-y-1/2"><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></button>
    <?php endif; ?>
  </dialog>
  <script src="/assets/js/product-zoom.js" defer></script>
  <?php endif; ?>

  <?php if ($d['highlights'] || !empty($d['description'])): ?>
  <section class="<?= $card ?> mt-gutter-lg flex flex-col gap-gutter-lg">
    <?php if ($d['highlights']): ?><div><h2 class="font-headline text-headline-md mb-gutter-md">Key Features</h2>
      <ul class="grid md:grid-cols-2 gap-x-gutter-xl gap-y-gutter-sm font-body text-body-md"><?php foreach ($d['highlights'] as $h): $kv = preg_match('/^([^:]{2,60}):\s*(.+)$/u', $h, $m) ? [$m[1], $m[2]] : null; ?><li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-body-lg text-success shrink-0" aria-hidden="true">check_circle</span><span class="min-w-0" style="overflow-wrap:anywhere"><?= $kv ? '<strong>' . e($kv[0]) . ':</strong> ' . e($kv[1]) : e($h) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if (!empty($d['description'])): ?><div><h2 class="font-headline text-headline-md mb-gutter-sm">About This Product</h2><p class="font-body text-body-lg max-w-prose" style="white-space:pre-line;overflow-wrap:anywhere"><?= e(trim($d['description'])) ?></p></div><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="mt-gutter-lg grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg items-start">
    <div class="<?= $card ?> min-w-0"><h2 class="font-headline text-headline-md mb-gutter-sm">Specifications</h2>
      <?php $shownRows = 0; foreach ($specs as $group => $rows): $isOpen = $shownRows < 14; $shownRows += count($rows); // long lists start with the later groups closed ?>
      <details <?= $isOpen ? 'open' : '' ?> class="spec border-t border-light-outline-variant first-of-type:border-t-0"><summary class="flex items-center justify-between py-3 cursor-pointer font-headline text-label-lg text-light-primary"><?= e($group) ?><span class="material-symbols-outlined spec-icon" aria-hidden="true">expand_more</span></summary>
        <table class="w-full text-left table-fixed"><tbody class="divide-y divide-light-outline-variant font-body text-body-md"><?php foreach ($rows as [$k, $val]): ?><tr><th scope="row" class="py-3 pr-4 w-2/5 align-top font-semibold text-light-on-surface-variant" style="overflow-wrap:anywhere"><?= e($k) ?></th><td class="py-3 align-top" style="white-space:pre-line;overflow-wrap:anywhere"><?= e($val) ?></td></tr><?php endforeach; ?></tbody></table></details>
      <?php endforeach; ?>
    </div>

    <?php if (db()): $sort = input_str($_GET, 'sort', 'newest'); if (!isset(REVIEW_SORTS[$sort])) $sort = 'newest';
      $limit = max(REVIEWS_STEP, min(500, (int)input_str($_GET, 'show', (string)REVIEWS_STEP)));
      $list = reviews_published($id, $sort, $limit); $canWrite = $user && review_can_write((int)$user['id'], $id); $mine = $canWrite ? review_mine((int)$user['id'], $id) : null;
      $self = fn(array $q) => '/product.php?' . http_build_query(['slug' => $d['slug']] + $q) . '#reviews'; ?>
    <div id="reviews" class="<?= $card ?> min-w-0 scroll-mt-40">
      <div class="flex items-center justify-between gap-gutter-sm"><h2 class="font-headline text-headline-md">Customer Reviews</h2>
        <?php if ($d['reviews'] > 0): ?><span class="shrink-0 px-2.5 py-1 rounded bg-success text-on-success font-label text-label-md tabular-nums"><?= number_format((float)$d['rating'], 1) ?> ★ (<?= number_format((int)$d['reviews']) ?>)</span><?php endif; ?></div>

      <?php if (!$list): ?><p class="mt-gutter-md font-body text-body-md text-light-on-surface-variant">No written reviews yet.</p><?php endif; ?>
      <?php if ($sum['count'] > 1): ?><form method="get" action="/product.php#reviews" class="mt-gutter-sm flex items-center gap-gutter-sm"><input type="hidden" name="slug" value="<?= e($d['slug']) ?>"><label for="review-sort" class="font-label text-label-md text-light-on-surface-variant">Sort by</label>
        <select id="review-sort" name="sort" data-submit-on-change class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-1.5 pl-3 pr-8 text-body-sm"><?php foreach (REVIEW_SORTS as $k => $l): ?><option value="<?= $k ?>" <?= $k === $sort ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><noscript><button class="font-label text-label-md text-light-primary">Go</button></noscript></form><?php endif; ?>
      <?php if ($list): ?><ul class="mt-gutter-sm divide-y divide-light-outline-variant"><?php foreach ($list as $r): ?>
        <li class="py-gutter-md flex flex-col gap-1" style="overflow-wrap:anywhere">
          <div class="flex items-start justify-between gap-gutter-md"><p class="font-headline text-label-lg min-w-0"><?= e($r['title'] ?: [5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Bad'][(int)$r['rating']]) ?></p><span class="shrink-0 px-2 py-0.5 rounded bg-success text-on-success font-label text-label-sm tabular-nums"><?= (int)$r['rating'] ?> ★</span></div>
          <?php if ($r['comment']): ?><p class="font-body text-body-md text-light-on-surface-variant" style="white-space:pre-line"><?= e($r['comment']) ?></p><?php endif; ?>
          <p class="font-body text-body-sm text-light-on-surface-variant"><?= e(reviewer_name($r['name'])) ?> • Verified Buyer • <?= date('j M Y', (int)$r['ts']) ?></p></li>
      <?php endforeach; ?></ul><?php endif; ?>
      <?php if ($sum['count'] > count($list)): ?><a href="<?= e($self(['sort' => $sort, 'show' => $limit + REVIEWS_STEP])) ?>" class="inline-block font-label text-label-lg text-light-primary hover:underline">Show more reviews</a><?php endif; ?>

      <div class="mt-gutter-md font-body text-body-md text-light-on-surface-variant">
        <?php if ($canWrite): ?><?php if ($mine): ?><p class="mb-gutter-sm"><?= $mine['is_approved'] ? 'Your review is published.' : 'Your review is waiting to be checked.' ?></p><?php endif; ?>
          <a href="#write-review" data-open-review class="inline-block px-gutter-md py-2.5 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40"><?= $mine ? 'Edit your review' : 'Write a review' ?></a>
        <?php elseif ($user): ?><p>You can write a review once this product has been delivered to you.</p>
        <?php else: ?><p>Bought this from us? <a href="<?= e(login_url($here)) ?>" class="text-light-primary font-semibold hover:underline">Log in</a> to write a review.</p><?php endif; ?>
      </div>
      <?php if ($canWrite): $rate = (int)($mine['rating'] ?? 0); $fld = 'w-full rounded border border-light-outline-variant px-3 py-2.5 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary'; ?>
      <form id="write-review" method="post" action="/review.php" class="mt-gutter-lg pt-gutter-lg border-t border-light-outline-variant flex flex-col gap-gutter-md max-w-2xl scroll-mt-40" data-review-form>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="slug" value="<?= e($d['slug']) ?>">
        <fieldset><legend class="font-label text-label-lg mb-gutter-sm">Your rating</legend><div class="flex flex-wrap gap-gutter-sm"><?php foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Bad'] as $r => $word): ?><label class="opt cursor-pointer inline-flex items-center gap-gutter-xs px-3 py-2 rounded font-label text-label-md"><input type="radio" name="rating" value="<?= $r ?>" required <?= $rate === $r ? 'checked' : '' ?> class="border-light-outline text-light-primary focus:ring-light-primary"><?= $r ?> ★ <?= $word ?></label><?php endforeach; ?></div></fieldset>
        <label class="flex flex-col gap-1"><span class="font-label text-label-lg">Title (optional)</span><input type="text" name="title" maxlength="150" value="<?= e($mine['title'] ?? '') ?>" class="<?= $fld ?>"></label>
        <label class="flex flex-col gap-1"><span class="font-label text-label-lg">Your review (optional)</span><textarea name="comment" rows="4" maxlength="2000" class="<?= $fld ?>"><?= e($mine['comment'] ?? '') ?></textarea></label>
        <p class="font-body text-body-sm text-light-on-surface-variant">Shown with your first name and last initial, after our team has checked it.</p>
        <button class="self-start px-gutter-xl py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Submit review</button>
      </form>
      <?php endif; ?>

    </div>
    <?php endif; ?>
  </section>

  <?php if ($similar): ?>
  <section class="mt-section"><h2 class="font-headline text-headline-md mb-gutter-md">Compare Similar <?= e($d['category']) ?></h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-gutter-md items-stretch"><?php foreach ($similar as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div></section>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
