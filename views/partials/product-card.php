<?php /** @var array $p */
require_once __DIR__ . '/../../app/core/wishlist.php';
$off = discount_pct($p['mrp'], $p['price']);
$emi = (int)round($p['price'] / 12);
$icons = ['air-conditioners'=>'ac_unit','refrigerators'=>'kitchen','led-tvs'=>'tv','microwave-ovens'=>'microwave','gas-stoves-cooktops'=>'local_fire_department'];
?>
<article class="h-full bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-md shadow-sm flex flex-col justify-between gap-gutter-md">
  <div class="flex flex-col gap-gutter-sm">
    <div class="relative bg-light-surface-container-low rounded p-gutter-md flex items-center justify-center h-48 overflow-hidden">
      <?php if ($off): ?><span class="absolute top-2 left-2 z-10 px-2 py-0.5 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-sm tabular-nums"><?= $off ?>% OFF</span><?php endif; ?>
      <button type="button" data-wishlist="<?= (int)$p['id'] ?>" aria-pressed="<?= in_array((int)$p['id'], wishlist_ids(), true) ? 'true' : 'false' ?>" aria-label="Save to wishlist" class="absolute top-2 right-2 z-10 w-8 h-8 rounded-full bg-light-surface-container-lowest border border-light-outline-variant flex items-center justify-center text-light-on-surface-variant hover:text-light-secondary">
        <span class="material-symbols-outlined text-body-lg">favorite</span></button>
      <a href="/product.php?slug=<?= e($p['slug']) ?>" class="absolute inset-0 flex items-center justify-center p-gutter-md" aria-label="<?= e($p['name']) ?>">
        <?php if (!empty($p['image'])): ?>
          <img src="<?= e(asset($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" class="w-full h-full object-contain">
        <?php else: ?>
          <span class="material-symbols-outlined text-light-outline-variant" style="font-size:88px"><?= e($icons[$p['category_slug']] ?? 'devices') ?></span>
        <?php endif; ?>
      </a>
    </div>
    <header class="flex flex-col gap-gutter-xs">
      <span class="font-label text-label-sm text-light-primary uppercase"><?= e($p['brand']) ?></span>
      <a href="/product.php?slug=<?= e($p['slug']) ?>" class="hover:text-light-primary"><h3 class="font-headline text-label-lg text-light-on-surface"><?= e($p['name']) ?></h3></a>
    </header>
    <div class="flex items-center gap-gutter-xs">
      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm bg-success text-on-success font-label text-label-sm tabular-nums"><?= number_format((float)$p['rating'], 1) ?> ★</span>
      <span class="font-body text-body-sm text-light-on-surface-variant tabular-nums">(<?= (int)$p['reviews'] ?>)</span>
    </div>
    <div class="flex flex-col gap-0.5">
      <div class="flex items-baseline gap-gutter-sm">
        <span class="font-headline text-headline-sm text-light-on-surface tabular-nums"><?= money($p['price']) ?></span>
        <?php if ($off): ?><span class="font-body text-body-sm text-light-on-surface-variant line-through tabular-nums"><?= money($p['mrp']) ?></span><?php endif; ?>
      </div>
      <p class="font-body text-body-sm text-light-primary font-semibold tabular-nums">EMI from <?= money($emi) ?>/month</p>
    </div>
  </div>
  <button type="button" data-add-to-cart="<?= (int)$p['id'] ?>" class="w-full inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-2.5 rounded bg-light-secondary text-light-on-secondary font-headline font-semibold hover:opacity-90">
    <span class="material-symbols-outlined text-body-lg">shopping_cart</span><span class="font-headline text-label-lg">Add to Cart</span>
  </button>
</article>
