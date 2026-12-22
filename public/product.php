<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/cart.php';
require_once __DIR__ . '/../app/core/wishlist.php';
session_boot();

$d = product_detail(input_str($_GET, 'slug'));
if (!$d) http_response_code(404);
$similar = $d ? array_slice(array_values(array_filter(catalog_products(), fn($x) => $x['category_slug'] === $d['category_slug'] && (int)$x['id'] !== (int)$d['id'])), 0, 4) : [];

$pageTitle = ($d['name'] ?? 'Product not found') . ' | Mann Traders';
$activeCat = $d['category_slug'] ?? '';
include __DIR__ . '/../views/partials/header.php';
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-sm p-gutter-md md:p-gutter-lg';
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
<?php if (!$d): ?>
  <div class="<?= $card ?> text-center">
    <h1 class="font-headline text-headline-md">We couldn't find that product</h1>
    <p class="text-light-on-surface-variant mt-1">It may no longer be sold.</p>
    <a href="/products.php" class="inline-block mt-gutter-md px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90">Browse products</a>
  </div>
<?php else:
  $id = (int)$d['id']; $off = discount_pct($d['mrp'], $d['price']);
  $stock = $d['stock'] ?? null;                       // null: sample data, which has no stock numbers
  $inStock = $stock === null || $stock > 0;
  $isSaved = in_array($id, wishlist_ids(), true); ?>
  <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-gutter-xs text-body-sm text-light-on-surface-variant mb-gutter-md">
    <a href="/" class="hover:text-light-primary">Home</a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <a href="/products.php?category=<?= e($d['category_slug']) ?>" class="hover:text-light-primary"><?= e($d['category']) ?></a><span class="material-symbols-outlined text-body-md" aria-hidden="true">chevron_right</span>
    <span class="text-light-on-surface font-semibold" aria-current="page"><?= e($d['name']) ?></span>
  </nav>

  <div class="<?= $card ?> grid md:grid-cols-2 gap-gutter-lg lg:gap-gutter-xl items-start">
    <div class="flex flex-col gap-gutter-md min-w-0">
      <div class="relative rounded bg-light-surface-container-low flex items-center justify-center overflow-hidden aspect-square md:aspect-[4/3] p-gutter-md">
        <?php if ($off): ?><span class="absolute top-3 left-3 z-10 px-2.5 py-1 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-md tabular-nums"><?= $off ?>% OFF</span><?php endif; ?>
        <?php if ($d['images']): ?><img data-main-photo src="<?= e(asset($d['images'][0])) ?>" alt="<?= e($d['name']) ?>" class="w-full h-full object-contain">
        <?php else: ?><span class="material-symbols-outlined text-light-outline-variant" style="font-size:140px" aria-hidden="true"><?= e(category_icon($d['category_slug'])) ?></span><?php endif; ?>
      </div>
      <?php if (count($d['images']) > 1): ?>
        <div class="flex flex-wrap gap-gutter-sm">
          <?php foreach ($d['images'] as $n => $src): ?><button type="button" data-photo="<?= e(asset($src)) ?>" aria-pressed="<?= $n ? 'false' : 'true' ?>" aria-label="Show photo <?= $n + 1 ?>" class="w-16 h-16 rounded bg-light-surface-container-low overflow-hidden"><img src="<?= e(asset($src)) ?>" alt="" class="w-full h-full object-contain p-1"></button><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="flex flex-col gap-gutter-md min-w-0">
      <div class="flex flex-col gap-gutter-xs">
        <span class="font-label text-label-md text-light-primary uppercase"><?= e($d['brand']) ?></span>
        <h1 class="font-headline text-headline-md md:text-headline-lg" style="overflow-wrap:anywhere"><?= e($d['name']) ?></h1>
        <p class="font-body text-body-sm text-light-on-surface-variant">Model: <?= e($d['model']) ?></p>
      </div>
      <?php if ($d['reviews'] > 0): ?>
        <div class="flex items-center gap-gutter-sm"><span class="px-2 py-0.5 rounded-sm bg-success text-on-success font-label text-label-sm tabular-nums"><?= number_format((float)$d['rating'], 1) ?> ★</span>
          <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= number_format((int)$d['reviews']) ?> <?= (int)$d['reviews'] === 1 ? 'rating' : 'ratings' ?></span></div>
      <?php endif; ?>
      <?php if (!empty($d['short_description'])): ?><p class="font-body text-body-lg text-light-on-surface-variant"><?= e($d['short_description']) ?></p><?php endif; ?>

      <div class="border-y border-light-outline-variant py-gutter-md">
        <p class="flex flex-wrap items-baseline gap-gutter-sm"><span class="font-headline text-display-lg-mobile tabular-nums"><?= money($d['price']) ?></span>
          <?php if ($off): ?><span class="font-body text-body-lg text-light-on-surface-variant line-through tabular-nums"><span class="sr-only">MRP </span><?= money($d['mrp']) ?></span><span class="font-label text-label-lg text-success tabular-nums">You save <?= money($d['mrp'] - $d['price']) ?></span><?php endif; ?></p>
        <p class="font-body text-body-md text-light-primary font-semibold tabular-nums mt-1">EMI from <?= money($d['price'] / 12) ?>/month</p>
      </div>

      <?php if ($inStock): ?>
        <p class="font-label text-label-lg <?= $stock !== null && $stock <= $d['low_stock'] ? 'text-warning' : 'text-success' ?>"><?= $stock !== null && $stock <= $d['low_stock'] ? 'Only ' . (int)$stock . ' left in stock' : 'In stock' ?></p>
        <div class="flex flex-wrap items-end gap-gutter-sm">
          <label class="flex flex-col gap-1"><span class="font-label text-label-md text-light-on-surface-variant">Quantity</span>
            <select id="qty" autocomplete="off" class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-3 pl-3 pr-8 text-body-md tabular-nums focus:border-light-primary focus:ring-1 focus:ring-light-primary"><?php for ($n = 1; $n <= max_qty($d); $n++): ?><option value="<?= $n ?>"><?= $n ?></option><?php endfor; ?></select></label>
          <button type="button" data-add-to-cart="<?= $id ?>" data-qty-from="qty" class="flex-1 min-w-[170px] inline-flex items-center justify-center gap-gutter-sm px-gutter-lg py-3 rounded bg-light-secondary text-light-on-secondary font-headline text-label-lg hover:opacity-90 disabled:opacity-50"><span class="material-symbols-outlined text-body-lg" aria-hidden="true">shopping_cart</span>Add to Cart</button>
          <button type="button" data-wishlist="<?= $id ?>" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-3 rounded border border-light-outline-variant font-headline text-label-lg hover:border-light-primary"><span class="material-symbols-outlined text-body-lg" aria-hidden="true">favorite</span><span class="text-light-on-surface">Wishlist</span></button>
        </div>
      <?php else: ?>
        <div class="rounded-md bg-light-error-container text-light-on-error-container px-gutter-md py-3"><p class="font-label text-label-lg">Out of stock</p>
          <p class="font-body text-body-md">Call us on <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="font-semibold underline"><?= e($phone) ?></a> to ask when it will be back.</p></div>
      <?php endif; ?>

      <?php if (!empty($d['delivery_info']) || !empty($d['warranty_info'])): ?>
      <ul class="flex flex-col gap-gutter-sm font-body text-body-md">
        <?php foreach ([['local_shipping', $d['delivery_info']], ['verified_user', $d['warranty_info']]] as [$ic, $txt]): if (!$txt) continue; ?>
          <li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-headline-sm text-light-primary" aria-hidden="true"><?= $ic ?></span><span><?= e($txt) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>

  <?php $about = $d['highlights'] || !empty($d['description']); ?>
  <div class="mt-gutter-lg grid gap-gutter-lg items-start <?= $about ? 'lg:grid-cols-2' : '' ?>">
    <?php if ($about): ?>
    <div class="flex flex-col gap-gutter-lg min-w-0">
      <?php if ($d['highlights']): ?><section class="<?= $card ?>"><h2 class="font-headline text-headline-sm mb-gutter-md">Highlights</h2>
        <ul class="flex flex-col gap-gutter-sm font-body text-body-md"><?php foreach ($d['highlights'] as $h): ?><li class="flex items-start gap-gutter-sm"><span class="material-symbols-outlined text-body-lg text-success mt-0.5" aria-hidden="true">check</span><span style="overflow-wrap:anywhere;min-width:0"><?= e($h) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if (!empty($d['description'])): ?><section class="<?= $card ?>"><h2 class="font-headline text-headline-sm mb-gutter-md">About this product</h2>
        <p class="font-body text-body-lg max-w-prose" style="white-space:pre-line;overflow-wrap:anywhere"><?= e(trim($d['description'])) ?></p></section><?php endif; ?>
    </div>
    <?php endif; ?>
    <section class="<?= $card ?> min-w-0"><h2 class="font-headline text-headline-sm mb-gutter-md">Specifications</h2>
      <div class="flex flex-col gap-gutter-lg">
      <?php foreach ($d['specs'] as $group => $rows): ?>
        <table class="w-full text-left font-body text-body-md table-fixed"><caption class="text-left font-label text-label-lg text-light-primary pb-gutter-sm"><?= e($group) ?></caption>
          <tbody><?php foreach ($rows as [$k, $val]): ?><tr class="border-t border-light-outline-variant"><th scope="row" class="w-2/5 py-2.5 pr-gutter-md align-top font-normal text-light-on-surface-variant" style="overflow-wrap:anywhere"><?= e($k) ?></th><td class="py-2.5 align-top" style="overflow-wrap:anywhere"><?= e($val) ?></td></tr><?php endforeach; ?></tbody></table>
      <?php endforeach; ?>
      </div></section>
  </div>

  <?php if ($similar): ?>
  <section class="mt-section"><h2 class="font-headline text-headline-md mb-gutter-md">Similar products</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-gutter-md items-stretch"><?php foreach ($similar as $p) include __DIR__ . '/../views/partials/product-card.php'; ?></div></section>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
