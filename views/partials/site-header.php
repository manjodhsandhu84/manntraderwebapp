<?php /* Full storefront header: announcement bar, search, nav. Variables come from header.php. */
$showOffers = shows('menu_offers') && shows('deals_section');
$allProducts = parse_url($here, PHP_URL_PATH) === '/products.php' && $activeCat === '' && $searchValue === ''; ?>
  <?php if (shows('announcement_on')): // Admin > Settings ?>
  <div class="bg-light-primary text-light-on-primary py-2 px-gutter-md">
    <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-gutter-sm text-center sm:text-left">
      <p class="font-label text-label-md mx-auto sm:mx-0"><?= e(setting('announcement_text')) ?></p>
      <?php $barLinks = array_filter([shows('bar_track_order') ? '<a href="/account/orders.php" class="hover:underline">Track Order</a>' : '', shows('bar_store_locator') ? '<a href="/#visit-store" class="hover:underline">Store Locator</a>' : '']);
      if ($barLinks): ?><div class="hidden md:flex items-center gap-gutter-md font-label text-label-md"><?= implode('<span>|</span>', $barLinks) ?></div><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <header class="sticky top-0 z-40 bg-light-surface-container-lowest border-b border-light-outline-variant shadow-sm">
    <div class="max-w-7xl mx-auto px-gutter-md lg:px-page-margin py-3 flex flex-wrap items-center justify-between gap-gutter-md">
      <div class="flex items-center gap-gutter-sm">
        <button type="button" data-menu-toggle aria-label="Open menu" class="lg:hidden p-2 rounded hover:bg-light-surface-container"><span class="material-symbols-outlined text-headline-md">menu</span></button>
        <a href="/" class="flex items-center gap-gutter-sm">
          <div class="w-10 h-10 rounded bg-light-primary text-light-on-primary flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-headline-md">bolt</span></div>
          <div class="flex flex-col"><span class="font-headline text-headline-sm text-light-primary leading-tight">Mann Traders</span>
          <span class="font-label text-label-sm text-light-on-surface-variant">Your Trusted Electronics Partner</span></div>
        </a>
      </div>
      <form action="/products.php" method="get" role="search" class="order-3 lg:order-2 w-full lg:flex-1 lg:max-w-xl">
        <label class="relative flex items-center w-full"><span class="sr-only">Search products</span>
          <span class="material-symbols-outlined absolute left-3.5 text-light-on-surface-variant text-headline-sm">search</span>
          <input type="search" name="q" value="<?= e($searchValue) ?>" placeholder="Search by product, brand or model number" class="w-full rounded-full border border-light-outline-variant bg-light-surface-container-low pl-11 pr-gutter-md py-2.5 text-body-md focus:bg-light-surface-container-lowest focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </label>
      </form>
      <div class="order-2 lg:order-3 flex items-center gap-gutter-sm md:gap-gutter-md">
        <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>" class="hidden xl:flex items-center gap-gutter-xs px-3 py-1.5 rounded bg-light-primary-container text-light-on-primary-container">
          <span class="material-symbols-outlined text-body-lg">call</span><span class="font-label text-label-md tabular-nums"><?= e($phone) ?></span></a>
        <?php if ($user): ?>
        <details class="relative" data-account-menu>
          <summary class="list-none cursor-pointer flex items-center gap-gutter-xs px-2.5 py-2 rounded hover:bg-light-surface-container">
            <span class="material-symbols-outlined text-headline-sm">account_circle</span><span class="hidden sm:inline font-label text-label-md max-w-[9rem] truncate">Hi, <?= e(strtok($user['name'], ' ')) ?></span><span class="material-symbols-outlined text-body-lg">expand_more</span></summary>
          <div class="absolute right-0 mt-1 w-56 z-50 rounded-md border border-light-outline-variant bg-light-surface-container-lowest shadow-lg py-1">
            <p class="px-gutter-md py-2 font-body text-body-sm text-light-on-surface-variant border-b border-light-outline-variant truncate">Signed in as <?= e($user['email']) ?></p>
            <a href="/account/orders.php" class="flex items-center gap-gutter-sm px-gutter-md py-2 font-label text-label-md hover:bg-light-surface-container"><span class="material-symbols-outlined text-body-lg">package_2</span>My Orders</a>
            <a href="/cart.php" class="flex items-center gap-gutter-sm px-gutter-md py-2 font-label text-label-md hover:bg-light-surface-container"><span class="material-symbols-outlined text-body-lg">shopping_cart</span>My Cart</a>
            <form method="post" action="/logout.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <button type="submit" class="w-full flex items-center gap-gutter-sm px-gutter-md py-2 font-label text-label-md text-light-error hover:bg-light-surface-container"><span class="material-symbols-outlined text-body-lg">logout</span>Log out</button></form>
          </div>
        </details>
        <?php else: ?>
        <a href="<?= e(login_url($here)) ?>" data-login-link class="flex items-center gap-gutter-xs px-2.5 py-2 rounded hover:bg-light-surface-container"><span class="material-symbols-outlined text-headline-sm">person</span><span class="hidden sm:inline font-label text-label-md">Login / Sign up</span></a>
        <?php endif; ?>
        <a href="/account/wishlist.php" aria-label="Wishlist" class="p-2 rounded hover:bg-light-surface-container"><span class="material-symbols-outlined text-headline-sm">favorite</span></a>
        <a href="/cart.php" class="flex items-center gap-gutter-xs px-3 py-2 rounded bg-light-surface-container-low border border-light-outline-variant hover:border-light-primary">
          <span class="material-symbols-outlined text-headline-sm text-light-primary">shopping_cart</span><span class="hidden sm:inline font-label text-label-md">Cart</span>
          <span data-cart-count <?= $count ? '' : 'hidden' ?> class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-light-secondary text-light-on-secondary font-label text-label-sm tabular-nums"><?= $count ?></span></a>
      </div>
    </div>
    <nav aria-label="Primary categories" class="hidden lg:block bg-light-surface-container-lowest border-t border-light-outline-variant">
      <div class="max-w-7xl mx-auto px-page-margin flex items-center justify-between">
        <ul class="flex items-center gap-gutter-lg py-2.5">
          <li class="flex"><a href="/products.php" <?= $allProducts ? 'aria-current="page"' : '' ?> class="inline-flex items-center gap-1 font-label text-label-lg <?= $allProducts ? 'text-light-primary' : 'hover:text-light-primary' ?>"><span class="material-symbols-outlined text-body-lg" aria-hidden="true">apps</span>All Categories</a></li>
          <?php foreach (array_slice($cats, 0, 5) as $c): ?><li><a href="/products.php?category=<?= e($c['slug']) ?>" <?= $c['slug'] === $activeCat ? 'aria-current="page"' : '' ?> class="font-label text-label-lg <?= $c['slug'] === $activeCat ? 'text-light-primary border-b-2 border-light-primary pb-2' : 'hover:text-light-primary' ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
          <?php if ($showOffers): ?><li><a href="/#deals-of-the-day" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-md"><span class="material-symbols-outlined text-body-md">local_offer</span>Offers</a></li><?php endif; ?>
        </ul>
        <a href="/account/orders.php" class="font-label text-label-md text-light-primary hover:underline">My Orders</a>
      </div>
    </nav>
    <nav id="mobile-menu" hidden aria-label="Mobile menu" class="lg:hidden border-t border-light-outline-variant bg-light-surface-container-lowest">
      <ul class="px-gutter-md py-gutter-sm flex flex-col">
        <?php foreach (array_slice($cats, 0, 8) as $c): ?><li><a href="/products.php?category=<?= e($c['slug']) ?>" class="block py-3 font-label text-label-lg border-b border-light-outline-variant"><?= e($c['name']) ?></a></li><?php endforeach; ?>
        <li><a href="/products.php" class="block py-3 font-label text-label-lg text-light-primary border-b border-light-outline-variant">All Categories</a></li>
        <?php if ($showOffers): ?><li><a href="/#deals-of-the-day" class="block py-3 font-label text-label-lg text-light-secondary">Offers</a></li><?php endif; ?>
        <li><a href="/account/orders.php" class="block py-3 font-label text-label-lg border-b border-light-outline-variant">My Orders</a></li>
        <?php if ($user): ?>
        <li><form method="post" action="/logout.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button type="submit" class="w-full text-left py-3 font-label text-label-lg text-light-error">Log out (<?= e(strtok($user['name'], ' ')) ?>)</button></form></li>
        <?php else: ?>
        <li><a href="<?= e(login_url($here)) ?>" class="block py-3 font-label text-label-lg text-light-primary">Login / Create account</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>
