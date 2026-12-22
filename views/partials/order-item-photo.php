<?php /** Small product photo. Needs $i (an order item). */ ?>
<div class="shrink-0 w-16 h-16 rounded bg-light-surface-container-low flex items-center justify-center overflow-hidden">
  <?php if (!empty($i['image'])): ?><img src="<?= e(asset($i['image'])) ?>" alt="" loading="lazy" class="w-full h-full object-contain p-1">
  <?php else: ?><span class="material-symbols-outlined text-light-outline-variant text-display-lg-mobile"><?= e(category_icon((string)$i['category_slug'])) ?></span><?php endif; ?>
</div>
