<?php /* Homepage banner slider. Needs $banners from banners_active(). */
$many = count($banners) > 1;
$mobiles = array_map(fn($b) => banner_mobile_image($b['image']), $banners); ?>
  <link href="/assets/css/banners.css" rel="stylesheet">
  <h1 class="sr-only">Mann Traders: home appliances and electronics</h1>
  <section aria-label="Featured offers" aria-roledescription="carousel" class="max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin pt-gutter-lg">
    <div class="bn<?= array_filter($mobiles) ? ' bn--tall' : '' ?>" data-banners>
      <ul class="bn-track" tabindex="-1">
        <?php foreach ($banners as $i => $b): $m = $mobiles[$i]; $link = (string)$b['link_url']; ?>
          <li class="bn-slide<?= $m ? '' : ' bn-slide--wide' ?>" data-slide>
            <?php if ($link !== ''): ?><a href="<?= e($link) ?>"><?php endif; ?>
            <picture>
              <?php if ($m): ?><source media="(max-width: 639px)" srcset="<?= e($m) ?>"><?php endif; ?>
              <img src="<?= e(asset($b['image'])) ?>" alt="<?= e($b['title']) ?>" width="2000" height="586" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
            </picture>
            <?php if ($link !== ''): ?></a><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($many): ?>
        <button type="button" class="bn-arrow bn-arrow--prev" data-prev aria-label="Previous banner"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button type="button" class="bn-arrow bn-arrow--next" data-next aria-label="Next banner"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
        <div class="bn-dots"><?php foreach ($banners as $i => $b): ?><button type="button" data-dot aria-label="Show banner <?= $i + 1 ?> of <?= count($banners) ?>"<?= $i ? '' : ' aria-current="true"' ?>></button><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
  </section>
  <?php if ($many): ?><script src="/assets/js/banners.js" defer></script><?php endif; ?>
