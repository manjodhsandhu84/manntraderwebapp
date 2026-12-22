<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/cart.php';
require_once __DIR__ . '/../app/core/wishlist.php';
require_once __DIR__ . '/../app/core/reviews.php';
session_boot();

$d = product_detail(input_str($_GET, 'slug'));
if (!$d) http_response_code(404);
$similar = $d ? array_slice(array_values(array_filter(catalog_products(), fn($x) => $x['category_slug'] === $d['category_slug'] && (int)$x['id'] !== (int)$d['id'])), 0, 4) : [];

$pageTitle = ($d['name'] ?? 'Product not found') . ' | Mann Traders';
$activeCat = $d['category_slug'] ?? '';
include __DIR__ . '/../views/partials/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-md md:p-gutter-lg';
$h2 = 'font-headline text-headline-md md:text-headline-lg mb-gutter-md';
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
  // Specification rows whose group is "Additional information" get their own full-width section.
  $extra = []; $specs = [];
  foreach ($d['specs'] as $g => $rows) { if (strcasecmp(trim($g), 'Additional information') === 0) $extra = array_merge($extra, $rows); else $specs[$g] = $rows; }
  // Installation charges are shown beside warranty and delivery instead.
  $install = '';
  foreach ($extra as $n => [$k, $val]) if (strcasecmp($k, 'Installation charges') === 0) { $install = $val; unset($extra[$n]); }
  // Two columns of roughly equal height, keeping the admin's order on phones.
  $cols = [[], []]; $all = array_sum(array_map(fn($r) => count($r) + 2, $specs)); $seen = 0;
  foreach ($specs as $g => $rows) { $cols[$seen > 0 && $seen + (count($rows) + 2) / 2 > $all / 2 ? 1 : 0][$g] = $rows; $seen += count($rows) + 2; }
  $sum = reviews_summary($id); ?>
  <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-gutter-xs text-body-sm text-light-on-surface-variant mb-gutter-md">
    <a href="/" class="hover:text-light-primary">Home</a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <a href="/products.php?category=<?= e($d['category_slug']) ?>" class="hover:text-light-primary"><?= e($d['category']) ?></a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <span class="text-light-on-surface font-semibold" aria-current="page"><?= e($d['name']) ?></span>
  </nav>

  <div class="grid lg:grid-cols-2 gap-gutter-lg lg:gap-gutter-xl items-start">
    <!-- Photos: stay in view while the details scroll -->
    <div class="<?= $card ?> lg:sticky lg:top-36 lg:z-20 flex flex-col gap-gutter-md min-w-0" data-gallery>
      <div class="relative flex items-center justify-center aspect-square lg:aspect-auto lg:h-[min(480px,calc(100vh-320px))] lg:min-h-[260px]">
        <?php if ($off): ?><span class="absolute top-0 left-0 z-10 px-2.5 py-1 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-md tabular-nums"><?= $off ?>% OFF</span><?php endif; ?>
        <?php if ($photos): ?><button type="button" data-zoom-open aria-haspopup="dialog" class="relative block w-full h-full cursor-zoom-in" aria-label="Enlarge photo of <?= e($d['name']) ?>"><img data-main-photo src="<?= e(asset($photos[0])) ?>" alt="" class="w-full h-full object-contain"><span data-zoom-lens hidden class="zoom-lens"></span></button>
        <?php else: ?><span class="material-symbols-outlined text-light-outline-variant" style="font-size:160px" aria-hidden="true"><?= e(category_icon($d['category_slug'])) ?></span><?php endif; ?>
      </div>
      <?php if ($photos): ?>
        <div data-zoom-pane hidden class="zoom-pane" aria-hidden="true"></div>
        <p class="text-center font-body text-body-sm text-light-on-surface-variant" aria-hidden="true"><span class="zoom-hint-mouse">Move over the photo to zoom. Click to enlarge.</span><span class="zoom-hint-touch">Tap the photo to zoom.</span></p>
      <?php endif; ?>
      <?php if (count($photos) > 1): $arrow = 'shrink-0 w-10 h-10 rounded-full flex items-center justify-center text-light-primary hover:bg-light-primary-container'; ?>
        <div class="flex items-center justify-center gap-gutter-sm">
          <button type="button" data-photo-step="-1" aria-label="Previous photo" class="<?= $arrow ?>"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span></button>
          <div class="flex gap-gutter-sm overflow-x-auto no-scrollbar p-0.5"><?php foreach ($photos as $n => $src): ?><button type="button" data-photo="<?= e(asset($src)) ?>" aria-pressed="<?= $n ? 'false' : 'true' ?>" aria-label="Show photo <?= $n + 1 ?> of <?= count($photos) ?>" class="shrink-0 w-16 h-16 rounded bg-light-surface-container-low overflow-hidden"><img src="<?= e(asset($src)) ?>" alt="" class="w-full h-full object-contain p-1"></button><?php endforeach; ?></div>
          <button type="button" data-photo-step="1" aria-label="Next photo" class="<?= $arrow ?>"><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></button>
        </div>
      <?php endif; ?>
    </div>

    <!-- Buying details -->
    <div class="<?= $card ?> flex flex-col gap-gutter-md min-w-0">
      <div class="flex items-start justify-between gap-gutter-md">
        <a href="/products.php?brand=<?= e(slugify($d['brand'])) ?>" class="font-label text-label-lg text-light-primary hover:underline">See all <?= e($d['brand']) ?> products</a>
        <button type="button" data-share="<?= e($d['name']) ?>" class="inline-flex items-center gap-1 font-label text-label-lg text-light-on-surface-variant hover:text-light-primary"><span class="material-symbols-outlined text-headline-sm" aria-hidden="true">share</span>Share</button>
      </div>
      <div>
        <h1 class="font-headline text-headline-md md:text-headline-lg" style="overflow-wrap:anywhere"><?= e($d['name']) ?></h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">Model: <?= e($d['model']) ?></p>
      </div>
      <?php if ($d['reviews'] > 0): ?><a href="#reviews" class="self-start inline-flex items-center gap-gutter-sm font-body text-body-md hover:text-light-primary"><?= stars_html((float)$d['rating'], 'text-headline-sm') ?><span class="tabular-nums"><?= number_format((float)$d['rating'], 1) ?> (<?= number_format((int)$d['reviews']) ?> <?= (int)$d['reviews'] === 1 ? 'rating' : 'ratings' ?>)</span></a><?php endif; ?>
      <?php if (!empty($d['short_description'])): ?><p class="font-body text-body-lg text-light-on-surface-variant"><?= e($d['short_description']) ?></p><?php endif; ?>

      <div>
        <p class="flex flex-wrap items-baseline gap-gutter-sm"><span class="font-headline text-display-lg-mobile text-light-primary tabular-nums"><?= money($d['price']) ?></span>
          <?php if ($off): ?><span class="font-body text-body-lg text-light-on-surface-variant tabular-nums">MRP <s><?= money($d['mrp']) ?></s></span><span class="font-label text-label-lg text-success tabular-nums">You save <?= money($d['mrp'] - $d['price']) ?></span><?php endif; ?></p>
        <p class="font-body text-body-sm text-light-on-surface-variant">Inclusive of all taxes</p>
        <p class="font-body text-body-lg mt-gutter-sm">EMI from <strong class="tabular-nums"><?= money($d['price'] / 12) ?>/month</strong></p>
      </div>

      <?php if ($inStock): ?>
        <div class="flex items-center gap-gutter-md">
          <label class="inline-flex items-center gap-gutter-sm"><span class="font-label text-label-lg">Quantity</span>
            <select id="qty" autocomplete="off" class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-2 pl-3 pr-8 text-body-md tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary"><?php for ($n = 1; $n <= max_qty($d); $n++): ?><option value="<?= $n ?>"><?= $n ?></option><?php endfor; ?></select></label>
          <p class="font-label text-label-lg <?= $low ? 'text-warning' : 'text-success' ?>"><?= $low ? 'Only ' . (int)$stock . ' left in stock' : 'In stock' ?></p>
        </div>
        <div class="flex items-center gap-gutter-sm">
          <button type="button" data-wishlist="<?= $id ?>" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="Save to wishlist" class="shrink-0 w-12 h-12 rounded-full border border-light-outline-variant flex items-center justify-center hover:border-light-primary"><span class="material-symbols-outlined text-headline-md" aria-hidden="true">favorite</span></button>
          <button type="button" data-add-to-cart="<?= $id ?>" data-qty-from="qty" class="flex-1 h-12 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40 disabled:opacity-50">Add to Cart</button>
          <button type="button" data-add-to-cart="<?= $id ?>" data-qty-from="qty" data-buy-now class="flex-1 h-12 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90 disabled:opacity-50">Buy Now</button>
        </div>
      <?php else: ?>
        <div class="rounded-md bg-light-error-container text-light-on-error-container px-gutter-md py-3"><p class="font-label text-label-lg">Out of stock</p>
          <p class="font-body text-body-md">Call us on <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="font-semibold underline"><?= e($phone) ?></a> to ask when it will be back.</p></div>
      <?php endif; ?>

      <?php if ($d['highlights']): ?>
      <section class="border-t border-light-outline-variant pt-gutter-md"><h2 class="font-headline text-headline-sm mb-gutter-sm">Key features</h2>
        <ul class="list-disc pl-5 flex flex-col gap-gutter-xs font-body text-body-md marker:text-light-secondary"><?php foreach ($d['highlights'] as $h): $kv = preg_match('/^([^:]{2,60}):\s*(.+)$/u', $h, $m) ? [$m[1], $m[2]] : null; ?><li style="overflow-wrap:anywhere"><?= $kv ? '<strong>' . e($kv[0]) . ':</strong> ' . e($kv[1]) : e($h) ?></li><?php endforeach; ?></ul></section>
      <?php endif; ?>

      <?php $tiles = array_filter([['verified_user', 'Warranty', $d['warranty_info'] ?? ''], ['local_shipping', 'Delivery', $d['delivery_info'] ?? ''], ['construction', 'Installation charges', $install]], fn($t) => (string)$t[2] !== ''); if ($tiles): ?>
      <div class="grid sm:grid-cols-2 gap-gutter-md border-t border-light-outline-variant pt-gutter-md">
        <?php foreach ($tiles as [$ic, $label, $txt]): ?><div class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-headline-md text-light-primary" aria-hidden="true"><?= $ic ?></span><div class="min-w-0"><p class="font-label text-label-lg"><?= $label ?></p><p class="font-body text-body-md text-light-on-surface-variant" style="overflow-wrap:anywhere"><?= e($txt) ?></p></div></div><?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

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

  <?php if (!empty($d['description'])): ?>
  <section class="mt-section"><h2 class="<?= $h2 ?>">About this product</h2>
    <div class="<?= $card ?>"><p class="font-body text-body-lg max-w-prose" style="white-space:pre-line;overflow-wrap:anywhere"><?= e(trim($d['description'])) ?></p></div></section>
  <?php endif; ?>

  <section class="mt-section"><h2 class="<?= $h2 ?>">Product specifications</h2>
    <div class="<?= $card ?> grid gap-x-gutter-xl items-start <?= $cols[1] ? 'lg:grid-cols-2' : '' ?>">
      <?php foreach (array_filter($cols) as $col): ?><div class="min-w-0"><?php foreach ($col as $group => $rows): ?>
        <details open class="spec border-b border-light-outline-variant"><summary class="flex items-center justify-between py-gutter-md cursor-pointer font-headline text-headline-sm text-light-primary"><?= e($group) ?><span class="material-symbols-outlined spec-icon" aria-hidden="true">expand_more</span></summary>
          <dl class="pb-gutter-md font-body text-body-md"><?php foreach ($rows as [$k, $val]): ?><div class="grid grid-cols-5 gap-gutter-md py-2"><dt class="col-span-2 font-semibold" style="overflow-wrap:anywhere"><?= e($k) ?></dt><dd class="col-span-3 text-light-on-surface-variant" style="white-space:pre-line;overflow-wrap:anywhere"><?= e($val) ?></dd></div><?php endforeach; ?></dl></details>
      <?php endforeach; ?></div><?php endforeach; ?>
    </div></section>

  <?php if ($extra): ?>
  <section class="mt-section"><h2 class="<?= $h2 ?>">Additional information</h2>
    <dl class="<?= $card ?> divide-y divide-light-outline-variant font-body text-body-lg"><?php foreach ($extra as [$k, $val]): ?><div class="grid md:grid-cols-3 gap-gutter-xs md:gap-gutter-lg py-gutter-md first:pt-0 last:pb-0"><dt class="font-semibold" style="overflow-wrap:anywhere"><?= e($k) ?></dt><dd class="md:col-span-2 text-light-on-surface-variant" style="white-space:pre-line;overflow-wrap:anywhere"><?= e($val) ?></dd></div><?php endforeach; ?></dl></section>
  <?php endif; ?>

  <?php if (db()): $sort = input_str($_GET, 'sort', 'newest'); if (!isset(REVIEW_SORTS[$sort])) $sort = 'newest';
    $limit = max(REVIEWS_STEP, min(500, (int)input_str($_GET, 'show', (string)REVIEWS_STEP)));
    $list = reviews_published($id, $sort, $limit); $canWrite = $user && review_can_write((int)$user['id'], $id); $mine = $canWrite ? review_mine((int)$user['id'], $id) : null;
    $self = fn(array $q) => '/product.php?' . http_build_query(['slug' => $d['slug']] + $q) . '#reviews'; ?>
  <section id="reviews" class="mt-section scroll-mt-40"><h2 class="<?= $h2 ?>">Ratings and reviews</h2>
    <div class="<?= $card ?>">
      <div class="grid md:grid-cols-2 gap-gutter-lg items-center">
        <?php if ($sum['count']): ?>
        <div class="flex items-center gap-gutter-lg">
          <div class="text-center shrink-0"><p class="font-headline text-light-primary tabular-nums" style="font-size:52px;line-height:1.1;font-weight:700"><?= number_format($sum['avg'], 1) ?></p><?= stars_html($sum['avg'], 'text-headline-sm') ?><p class="font-body text-body-md"><?= $sum['count'] ?> <?= $sum['count'] === 1 ? 'rating' : 'ratings' ?></p></div>
          <ul class="flex-1 flex flex-col gap-gutter-xs font-body text-body-md tabular-nums"><?php foreach ($sum['by'] as $r => $n): ?><li class="flex items-center gap-gutter-sm"><span class="w-7"><?= $r ?> ★</span><span class="flex-1 h-2 rounded-full bg-light-surface-container-high overflow-hidden" aria-hidden="true"><span class="block h-full bg-light-secondary" style="width:<?= round($n / $sum['count'] * 100, 1) ?>%"></span></span><span class="w-8 text-right"><?= $n ?><span class="sr-only"> ratings</span></span></li><?php endforeach; ?></ul>
        </div>
        <?php else: ?><p class="font-body text-body-lg text-light-on-surface-variant">No customer reviews yet.</p><?php endif; ?>
        <div class="md:justify-self-end font-body text-body-md">
          <?php if ($canWrite): ?><?php if ($mine): ?><p class="text-light-on-surface-variant"><?= $mine['is_approved'] ? 'Your review is published.' : 'Your review is waiting to be checked.' ?></p><?php endif; ?>
            <a href="#write-review" data-open-review class="inline-block mt-1 px-gutter-lg py-3 rounded border border-light-primary text-light-primary font-headline text-label-lg hover:bg-light-primary-container/40"><?= $mine ? 'Edit your review' : 'Write a review' ?></a>
          <?php elseif ($user): ?><p class="text-light-on-surface-variant max-w-xs">You can write a review once this product has been delivered to you.</p>
          <?php else: ?><p class="text-light-on-surface-variant max-w-xs">Bought this from us? <a href="<?= e(login_url($here)) ?>" class="text-light-primary font-semibold hover:underline">Log in</a> to write a review.</p><?php endif; ?>
        </div>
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

      <?php if ($list): ?>
      <?php if ($sum['count'] > 1): ?><form method="get" action="/product.php#reviews" class="mt-gutter-lg flex justify-end items-center gap-gutter-sm"><input type="hidden" name="slug" value="<?= e($d['slug']) ?>"><label for="review-sort" class="font-label text-label-md text-light-on-surface-variant">Sort by</label>
        <select id="review-sort" name="sort" data-submit-on-change class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-2 pl-3 pr-8 text-body-md"><?php foreach (REVIEW_SORTS as $k => $l): ?><option value="<?= $k ?>" <?= $k === $sort ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><noscript><button class="font-label text-label-md text-light-primary">Go</button></noscript></form><?php endif; ?>
      <ul class="mt-gutter-md divide-y divide-light-outline-variant border-t border-light-outline-variant">
        <?php foreach ($list as $r): $who = reviewer_name($r['name']); preg_match('/^./us', $who, $ini); ?>
          <li class="py-gutter-lg grid md:grid-cols-4 gap-gutter-sm md:gap-gutter-lg">
            <div class="flex items-center md:items-start gap-gutter-sm"><span class="shrink-0 w-10 h-10 rounded-full bg-light-primary-container text-light-on-primary-container flex items-center justify-center font-headline text-label-lg uppercase" aria-hidden="true"><?= e($ini[0] ?? '') ?></span><div class="min-w-0"><p class="font-label text-label-lg" style="overflow-wrap:anywhere"><?= e($who) ?></p><p class="font-body text-body-sm text-light-on-surface-variant"><?= date('j M Y', (int)$r['ts']) ?></p></div></div>
            <div class="md:col-span-3 min-w-0" style="overflow-wrap:anywhere"><?= stars_html((float)$r['rating'], 'text-headline-sm') ?><?php if ($r['title']): ?><p class="font-headline text-label-lg mt-1"><?= e($r['title']) ?></p><?php endif; ?><?php if ($r['comment']): ?><p class="font-body text-body-md text-light-on-surface-variant mt-1" style="white-space:pre-line"><?= e($r['comment']) ?></p><?php endif; ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($sum['count'] > count($list)): ?><a href="<?= e($self(['sort' => $sort, 'show' => $limit + REVIEWS_STEP])) ?>" class="inline-block font-label text-label-lg text-light-primary hover:underline">Show more reviews</a><?php endif; ?>
      <?php endif; ?>
    </div></section>
  <?php endif; ?>

  <?php if ($similar): ?>
  <section class="mt-section"><h2 class="<?= $h2 ?>">Similar products</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($similar as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div></section>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
