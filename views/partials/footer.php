<?php $phone = store_phone(); $mail = store_email(); $cats = $cats ?? catalog_categories(); ?>
  <?php if (empty($focusedHeader)): ?>
  <footer class="bg-light-primary text-light-on-primary pt-gutter-xl pb-gutter-lg mt-section">
    <div class="max-w-7xl mx-auto px-gutter-md lg:px-page-margin">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-xl pb-gutter-xl border-b border-light-on-primary/20">
        <div class="flex flex-col gap-gutter-sm"><h3 class="font-headline text-headline-sm">Mann Traders</h3>
          <p class="font-body text-body-sm text-light-primary-container">Your trusted electronics partner since 2001. Genuine appliances, transparent pricing, and dedicated local installation &amp; service.</p></div>
        <div class="flex flex-col gap-gutter-sm"><h4 class="font-headline text-label-lg">Shop Categories</h4>
          <ul class="flex flex-col gap-gutter-xs font-body text-body-sm text-light-primary-container">
            <?php foreach (array_slice($cats, 0, 6) as $c): ?><li><a href="/products.php?category=<?= e($c['slug']) ?>" class="hover:underline"><?= e($c['name']) ?></a></li><?php endforeach; ?>
            <li><a href="/categories.php" class="hover:underline">All Categories</a></li></ul></div>
        <div class="flex flex-col gap-gutter-sm"><h4 class="font-headline text-label-lg">Customer Care &amp; Policies</h4>
          <ul class="flex flex-col gap-gutter-xs font-body text-body-sm text-light-primary-container">
            <li><a href="/account/orders.php" class="hover:underline">Track Your Order</a></li><li><a href="#" class="hover:underline">Return &amp; Replacement Policy</a></li>
            <li><a href="#" class="hover:underline">Brand Warranty Support</a></li><li><a href="#" class="hover:underline">Shipping &amp; Installation</a></li></ul></div>
        <div class="flex flex-col gap-gutter-sm"><h4 class="font-headline text-label-lg">Contact</h4>
          <p class="font-body text-body-sm text-light-primary-container tabular-nums">Call / WhatsApp: <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="hover:underline"><?= e($phone) ?></a></p>
          <p class="font-body text-body-sm text-light-primary-container"><a href="mailto:<?= e($mail) ?>" class="hover:underline"><?= e($mail) ?></a></p>
          <p class="font-body text-body-sm text-light-primary-container"><a href="<?= e(store_map_url()) ?>" target="_blank" rel="noopener" class="hover:underline"><?= e(store_address()) ?></a></p></div>
      </div>
      <div class="pt-gutter-lg flex flex-col md:flex-row items-center justify-between gap-gutter-md">
        <p class="font-body text-body-sm text-light-primary-container">© <?= date('Y') ?> Mann Traders. All rights reserved.</p>
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <?php foreach (['UPI','Cards','Net Banking','COD'] as $m): ?><span class="px-2.5 py-1 rounded bg-light-surface-container-lowest text-light-on-surface font-label text-label-sm"><?= $m ?></span><?php endforeach; ?>
          <?php if (shows('emi_badges')): ?><span class="px-2.5 py-1 rounded bg-light-secondary text-light-on-secondary font-label text-label-sm">No-Cost EMI</span><?php endif; ?></div>
      </div>
    </div>
  </footer>
  <?php endif; ?>
</div>
<div id="toast" <?= !empty($flash) ? 'data-flash' : 'hidden' ?> role="status" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-4 py-2 rounded bg-light-on-surface text-light-surface-container-lowest font-label text-label-md shadow-lg"><?= e($flash ?? '') ?></div>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
