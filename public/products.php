<?php
require_once __DIR__ . '/../app/core/helpers.php';
require_once __DIR__ . '/../app/core/catalog.php';
require_once __DIR__ . '/../app/core/settings.php';

const PER_PAGE = 12;

// ---- Read and clean request parameters ----------------------------------------------------
function req_list(string $key): array {
    $v = $_GET[$key] ?? [];
    return array_values(array_filter((array)$v, fn($x) => is_string($x) && $x !== '' && strlen($x) < 80));
}
$catSlug = preg_replace('/[^a-z0-9-]/', '', strtolower(input_str($_GET, 'category')));
$q       = substr(trim(input_str($_GET, 'q')), 0, 80);
$brandsSel = array_map('slugify', req_list('brand'));
$priceSel  = input_str($_GET, 'price'); if (!preg_match('/^\d*-\d*$/', $priceSel)) $priceSel = '';
$ratingSel = array_values(array_intersect(req_list('rating'), ['3', '4']));
$attrSel   = [];
foreach ((array)($_GET['attr'] ?? []) as $k => $vals) if (is_string($k)) $attrSel[preg_replace('/[^a-z0-9-]/', '', $k)] = array_map('strval', array_filter((array)$vals, 'is_string'));
$sortOptions = ['popularity' => 'Popularity', 'newest' => 'Newest', 'price_asc' => 'Price: Low to High', 'price_desc' => 'Price: High to Low', 'rating' => 'Customer Rating', 'discount' => 'Discount'];
if ($q !== '') $sortOptions = ['relevance' => 'Relevance'] + $sortOptions;
$sort = input_str($_GET, 'sort', $q !== '' ? 'relevance' : 'popularity');
if (!isset($sortOptions[$sort])) $sort = $q !== '' ? 'relevance' : 'popularity';
$page = max(1, (int)input_str($_GET, 'page', '1'));

// ---- Category and search --------------------------------------------------------------------
$activeCat = category_map()[$catSlug] ?? null;
$catSlugs = $activeCat ? category_slugs_in($catSlug) : [];     // a group or category also lists what is inside it
$types = $activeCat ? category_children($catSlug) : ($catSlug === '' && $q === '' ? catalog_categories() : []);     // shortcuts shown above the products
$parentCat = $activeCat && $activeCat['parent'] ? category_map()[$activeCat['parent']] : null;
$notFound = $catSlug !== '' && !$activeCat;

$all = catalog_products();
$base = array_values(array_filter($all, function ($p) use ($catSlug, $catSlugs, $q) {
    if ($catSlug !== '' && !in_array($p['category_slug'], $catSlugs, true)) return false;
    if ($q !== '') {
        $hay = strtolower($p['name'] . ' ' . $p['brand'] . ' ' . $p['model'] . ' ' . $p['category']);
        foreach (preg_split('/\s+/', strtolower($q)) as $w) if (strpos($hay, $w) === false) return false;
    }
    return true;
}));

// ---- Filter definitions ---------------------------------------------------------------------
$defs = $catSlug !== '' ? catalog_filter_defs($catSlug) : [];
function price_buckets(array $products, string $catSlug): array {
    if ($catSlug === 'air-conditioners') return [['0-30000', 'Under ₹30,000'], ['30000-45000', '₹30,000 – ₹45,000'], ['45000-', 'Above ₹45,000']];
    $max = $products ? max(array_column($products, 'price')) : 30000;
    $step = max(5000, (int)(ceil($max / 3 / 5000) * 5000));
    return [['0-' . $step, 'Under ' . money($step)], [$step . '-' . 2 * $step, money($step) . ' – ' . money(2 * $step)], [2 * $step . '-', 'Above ' . money(2 * $step)]];
}
$buckets = price_buckets($base, $catSlug);
$brandCounts = [];
foreach ($base as $p) { $brandCounts[$p['brand_slug']] ??= ['name' => $p['brand'], 'n' => 0]; $brandCounts[$p['brand_slug']]['n']++; }
uasort($brandCounts, fn($a, $b) => [$b['n'], $a['name']] <=> [$a['n'], $b['name']]);

// ---- Apply filters --------------------------------------------------------------------------
$attrName = array_column($defs, 'name', 'slug');
[$pMin, $pMax] = $priceSel !== '' ? explode('-', $priceSel) : ['', ''];
$minRating = $ratingSel ? min(array_map('intval', $ratingSel)) : 0;
$list = array_values(array_filter($base, function ($p) use ($brandsSel, $pMin, $pMax, $minRating, $attrSel, $attrName) {
    if ($brandsSel && !in_array($p['brand_slug'], $brandsSel, true)) return false;
    if ($pMin !== '' && $p['price'] < (int)$pMin) return false;
    if ($pMax !== '' && $p['price'] >= (int)$pMax) return false;
    if ($minRating && $p['rating'] < $minRating) return false;
    foreach ($attrSel as $slug => $vals) {
        if (!$vals || !isset($attrName[$slug])) continue;
        if (!array_intersect($vals, $p['attrs'][$attrName[$slug]] ?? [])) return false;
    }
    return true;
}));

$score = function ($p) use ($q) {
    $l = strtolower($q); $s = 0;
    if (stripos($p['name'], $l) !== false) $s += 3;
    if (stripos($p['brand'], $l) !== false || stripos($p['model'], $l) !== false) $s += 2;
    if (stripos($p['category'], $l) !== false) $s += 1;
    return $s;
};
usort($list, match ($sort) {
    'newest'     => fn($a, $b) => [$b['created_at'], (int)$b['id']] <=> [$a['created_at'], (int)$a['id']],
    'price_asc'  => fn($a, $b) => $a['price'] <=> $b['price'],
    'price_desc' => fn($a, $b) => $b['price'] <=> $a['price'],
    'rating'     => fn($a, $b) => [$b['rating'], $b['reviews']] <=> [$a['rating'], $a['reviews']],
    'discount'   => fn($a, $b) => discount_pct($b['mrp'], $b['price']) <=> discount_pct($a['mrp'], $a['price']),
    'relevance'  => fn($a, $b) => [$score($b), $b['sales']] <=> [$score($a), $a['sales']],
    default      => fn($a, $b) => $b['sales'] <=> $a['sales'],
});

$total = count($list);
$pages = max(1, (int)ceil($total / PER_PAGE));
$page  = min($page, $pages);
$shown = array_slice($list, ($page - 1) * PER_PAGE, PER_PAGE);

// ---- URL helpers ----------------------------------------------------------------------------
function url_with(array $over = []): string {
    $params = array_merge($_GET, $over);
    unset($params['page']);
    if (($over['page'] ?? 1) > 1) $params['page'] = $over['page'];
    foreach ($params as $k => $v) if ($v === null || $v === '' || $v === []) unset($params[$k]);
    return '/products.php' . ($params ? '?' . http_build_query($params) : '');
}
function url_without_value(string $key, string $val, ?string $sub = null): string {
    $strings = fn($a) => array_filter((array)$a, 'is_string');   // drop nested lists from crafted URLs
    $cur = $_GET[$key] ?? [];
    if ($sub !== null) { $cur = (array)$cur; $cur[$sub] = array_values(array_diff($strings($cur[$sub] ?? []), [$val])); }
    else $cur = array_values(array_diff($strings($cur), [$val]));
    return url_with([$key => $cur]);
}

// ---- Active filter chips --------------------------------------------------------------------
$chips = [];
foreach ($brandsSel as $b) if (isset($brandCounts[$b])) $chips[] = [$brandCounts[$b]['name'], url_without_value('brand', $b)];
foreach ($buckets as [$v, $label]) if ($priceSel === $v) $chips[] = [$label, url_with(['price' => null])];
foreach ($defs as $d) foreach ($attrSel[$d['slug']] ?? [] as $v) $chips[] = [preg_replace('/ \(.*\)$/', '', $v), url_without_value('attr', $v, $d['slug'])];
foreach ($ratingSel as $r) $chips[] = [$r . '★ & above', url_without_value('rating', $r)];
$clearAll = url_with(['brand' => null, 'price' => null, 'attr' => null, 'rating' => null]);

// ---- Page text ------------------------------------------------------------------------------
$title = $activeCat['name'] ?? ($q !== '' ? 'Search results for “' . $q . '”' : 'All Products');
if ($notFound) { http_response_code(404); $title = 'Category not found'; }
$from = $total ? ($page - 1) * PER_PAGE + 1 : 0; $to = min($total, $page * PER_PAGE);
$count = $total === 0 ? 'No models found' : ($total === 1 ? 'Showing 1 model' : "Showing {$from}–{$to} of {$total} models");
$sub = $count . ($total && $catSlug === 'air-conditioners' && shows('ac_installation') ? ' • Free standard installation included' : '');
$pageTitle = $title . ' | Mann Traders';
$searchValue = $q;
$activeCat = $catSlug;
include __DIR__ . '/../views/partials/header.php';

function chk(bool $on): string { return $on ? 'checked' : ''; }
?>
<main class="flex-1 max-w-7xl w-full mx-auto px-gutter-md lg:px-page-margin py-gutter-lg">
  <nav aria-label="Breadcrumb" class="flex items-center gap-gutter-xs text-body-sm text-light-on-surface-variant mb-gutter-md">
    <a href="/" class="hover:text-light-primary">Home</a>
    <?php if ($parentCat): ?><span class="material-symbols-outlined text-body-md">chevron_right</span>
    <a href="/products.php?category=<?= e($parentCat['slug']) ?>" class="hover:text-light-primary"><?= e($parentCat['name']) ?></a><?php endif; ?>
    <span class="material-symbols-outlined text-body-md">chevron_right</span>
    <span class="text-light-on-surface font-semibold"><?= e($title) ?></span>
  </nav>

<?php if ($notFound): ?>
  <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
    <h1 class="font-headline text-headline-md">We couldn't find that category</h1>
    <p class="text-light-on-surface-variant mt-1">Pick one from the menu above, or <a href="/products.php" class="text-light-primary hover:underline">browse all products</a>.</p>
  </div>
<?php else: ?>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md mb-gutter-lg">
    <div>
      <h1 class="font-headline text-headline-md md:text-headline-lg"><?= e($title) ?></h1>
      <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums"><?= e($sub) ?></p>
    </div>
    <div class="flex items-center gap-gutter-sm">
      <button type="button" data-filter-toggle class="lg:hidden inline-flex items-center gap-gutter-xs px-3 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md">
        <span class="material-symbols-outlined text-body-lg">tune</span>Filters<?= $chips ? ' (' . count($chips) . ')' : '' ?></button>
      <label class="flex items-center gap-gutter-sm">
        <span class="font-label text-label-md text-light-on-surface-variant whitespace-nowrap">Sort by:</span>
        <select name="sort" form="filters" data-submit-on-change class="rounded border border-light-outline-variant bg-light-surface-container-lowest py-2 pl-3 pr-8 text-body-md focus:border-light-primary focus:ring-1 focus:ring-light-primary">
          <?php foreach ($sortOptions as $v => $l): ?><option value="<?= $v ?>" <?= $v === $sort ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
  </div>

  <?php if ($types): ?>
  <nav aria-label="Categories" class="flex flex-wrap gap-gutter-sm mb-gutter-lg"><?php foreach ($types as $t): ?><a href="/products.php?category=<?= e($t['slug']) ?>" class="px-3 py-1.5 rounded-full border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md hover:border-light-primary hover:text-light-primary"><?= e($t['name']) ?> (<?= (int)$t['total'] ?>)</a><?php endforeach; ?></nav>
  <?php endif; ?>
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <aside id="filter-panel" aria-label="Filters" class="hidden lg:flex lg:col-span-3 flex-col gap-gutter-lg bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-gutter-lg shadow-sm">
      <form id="filters" method="get" action="/products.php" class="flex flex-col gap-gutter-lg">
        <?php if ($catSlug !== ''): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <div class="flex items-center justify-between border-b border-light-outline-variant pb-gutter-sm">
          <h2 class="font-headline text-headline-sm">Filters</h2>
          <div class="flex items-center gap-gutter-md">
            <a href="<?= e($clearAll) ?>" class="font-label text-label-md text-light-primary hover:underline">Clear All</a>
            <button type="button" data-filter-toggle aria-label="Close filters" class="lg:hidden p-1"><span class="material-symbols-outlined">close</span></button>
          </div>
        </div>

        <?php if ($brandCounts): ?>
        <fieldset class="flex flex-col gap-gutter-sm border-b border-light-outline-variant pb-gutter-md">
          <legend class="font-headline text-label-lg mb-gutter-sm">Brand</legend>
          <?php foreach ($brandCounts as $slug => $b): ?>
            <label class="flex items-center gap-gutter-sm cursor-pointer"><input type="checkbox" name="brand[]" value="<?= e($slug) ?>" <?= chk(in_array($slug, $brandsSel, true)) ?> class="rounded border-light-outline text-light-primary focus:ring-light-primary">
              <span class="font-body text-body-md"><?= e($b['name']) ?> (<?= $b['n'] ?>)</span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php endif; ?>

        <fieldset class="flex flex-col gap-gutter-sm border-b border-light-outline-variant pb-gutter-md">
          <legend class="font-headline text-label-lg mb-gutter-sm">Price Range</legend>
          <?php foreach ($buckets as [$v, $label]): ?>
            <label class="flex items-center gap-gutter-sm cursor-pointer"><input type="radio" name="price" value="<?= e($v) ?>" <?= chk($priceSel === $v) ?> class="border-light-outline text-light-primary focus:ring-light-primary">
              <span class="font-body text-body-md tabular-nums"><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </fieldset>

        <?php foreach ($defs as $d): if (!$d['values']) continue; ?>
        <fieldset class="flex flex-col gap-gutter-sm border-b border-light-outline-variant pb-gutter-md">
          <legend class="font-headline text-label-lg mb-gutter-sm"><?= e($d['name']) ?></legend>
          <?php foreach ($d['values'] as $v): ?>
            <label class="flex items-center gap-gutter-sm cursor-pointer"><input type="checkbox" name="attr[<?= e($d['slug']) ?>][]" value="<?= e($v) ?>" <?= chk(in_array($v, $attrSel[$d['slug']] ?? [], true)) ?> class="rounded border-light-outline text-light-primary focus:ring-light-primary">
              <span class="font-body text-body-md"><?= e($v) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>

        <fieldset class="flex flex-col gap-gutter-sm">
          <legend class="font-headline text-label-lg mb-gutter-sm">Customer Rating</legend>
          <?php foreach (['4', '3'] as $r): ?>
            <label class="flex items-center gap-gutter-sm cursor-pointer"><input type="checkbox" name="rating[]" value="<?= $r ?>" <?= chk(in_array($r, $ratingSel, true)) ?> class="rounded border-light-outline text-light-primary focus:ring-light-primary">
              <span class="font-body text-body-md"><?= $r ?>★ &amp; above</span></label>
          <?php endforeach; ?>
        </fieldset>
        <noscript><button class="px-gutter-md py-2 rounded bg-light-primary text-light-on-primary font-label text-label-lg">Apply filters</button></noscript>
      </form>
    </aside>

    <div class="lg:col-span-9 flex flex-col gap-gutter-lg">
      <?php if ($chips): ?>
      <div class="flex flex-wrap items-center gap-gutter-sm" aria-label="Active filters">
        <?php foreach ($chips as [$label, $href]): ?>
          <a href="<?= e($href) ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-md hover:opacity-90" aria-label="Remove filter <?= e($label) ?>">
            <span><?= e($label) ?></span><span class="material-symbols-outlined text-body-md">close</span></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!$shown): ?>
        <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-xl text-center">
          <span class="material-symbols-outlined text-light-outline" style="font-size:56px">search_off</span>
          <h2 class="font-headline text-headline-sm mt-2">No products match these filters</h2>
          <p class="text-light-on-surface-variant mt-1">Remove a filter or <a href="<?= e($clearAll) ?>" class="text-light-primary hover:underline">clear all filters</a>.</p>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-gutter-md items-stretch">
          <?php foreach ($shown as $p) include __DIR__ . '/../views/partials/product-card.php'; ?>
        </div>
        <?php if ($pages > 1): ?>
        <nav aria-label="Pagination" class="flex items-center justify-center gap-gutter-xs">
          <?php if ($page > 1): ?><a href="<?= e(url_with(['page' => $page - 1])) ?>" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md hover:border-light-primary">Previous</a><?php endif; ?>
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="<?= e(url_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?> class="w-10 h-10 inline-flex items-center justify-center rounded font-label text-label-md tabular-nums <?= $i === $page ? 'bg-light-primary text-light-on-primary' : 'border border-light-outline-variant bg-light-surface-container-lowest hover:border-light-primary' ?>"><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><a href="<?= e(url_with(['page' => $page + 1])) ?>" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest font-label text-label-md hover:border-light-primary">Next</a><?php endif; ?>
        </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</main>
<?php include __DIR__ . '/../views/partials/footer.php'; ?>
