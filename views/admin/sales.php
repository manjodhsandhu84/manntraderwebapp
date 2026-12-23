<?php
/** Sales tiles and graphs on the dashboard. Expects: $pdo. */
require_once __DIR__ . '/../../app/core/sales.php';
$today = new DateTimeImmutable('today'); $thisMonth = $today->modify('first day of this month'); $thisYear = $today->setDate((int)$today->format('Y'), 1, 1);
$tomorrow = $today->modify('+1 day'); $monday = $today->modify('monday this week');
$tiles = [
    ['Today',      sales_total($pdo, $today, $tomorrow),     'Yesterday',  sales_total($pdo, $today->modify('-1 day'), $today)],
    ['This week',  sales_total($pdo, $monday, $tomorrow),    'Last week',  sales_total($pdo, $monday->modify('-7 days'), $monday)],
    ['This month', sales_total($pdo, $thisMonth, $tomorrow), 'Last month', sales_total($pdo, $thisMonth->modify('-1 month'), $thisMonth)],
    ['This year',  sales_total($pdo, $thisYear, $tomorrow),  'Last year',  sales_total($pdo, $thisYear->modify('-1 year'), $thisYear)],
];
// Month and year being looked at: ?month=2026-12&year=2026, kept between the first order and today
$first = sales_first_date($pdo) ?? $today;
$firstMonth = min($first->modify('first day of this month')->setTime(0, 0), $thisMonth); $firstYear = min($first->setDate((int)$first->format('Y'), 1, 1)->setTime(0, 0), $thisYear);
$m = input_str($_GET, 'month'); $y = input_str($_GET, 'year');
$month = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $m) ? max($firstMonth, min($thisMonth, new DateTimeImmutable("$m-01"))) : $thisMonth;
$year  = preg_match('/^20\d\d$/', $y) ? max($firstYear, min($thisYear, new DateTimeImmutable("$y-01-01"))) : $thisYear;
$link = fn($mm, $yy) => '/admin/index.php?month=' . $mm->format('Y-m') . '&year=' . $yy->format('Y') . '#sales';
$charts = [
    ['month', $month == $thisMonth ? 'This month' : 'Month', $month->format('F Y'), 'Day', sales_bars($pdo, $month, 'day'),
        $month > $firstMonth ? $link($month->modify('-1 month'), $year) : null, $month < $thisMonth ? $link($month->modify('+1 month'), $year) : null],
    ['year', $year == $thisYear ? 'This year' : 'Year', $year->format('Y'), 'Month', sales_bars($pdo, $year, 'month'),
        $year > $firstYear ? $link($month, $year->modify('-1 year')) : null, $year < $thisYear ? $link($month, $year->modify('+1 year')) : null],
];
$top = sales_top_products($pdo, $year, $year->modify('+1 year')); $topMax = $top ? max(1, (float)$top[0]['amount']) : 1;
$card = 'bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-gutter-md min-w-0';
$nav = function (?string $url, string $icon, string $label): void {
    $c = 'w-10 h-10 rounded-full border border-light-outline-variant inline-flex items-center justify-center'; $i = '<span class="material-symbols-outlined text-body-lg" aria-hidden="true">' . $icon . '</span>';
    echo $url ? '<a href="' . e($url) . '" aria-label="' . e($label) . '" title="' . e($label) . '" class="' . $c . ' text-light-primary hover:border-light-primary">' . $i . '</a>' : '<span class="' . $c . ' text-light-outline-variant" aria-hidden="true">' . $i . '</span>';
}; ?>
<section id="sales" class="mb-gutter-lg scroll-mt-6 flex flex-col gap-gutter-md">
  <div><h2 class="font-headline text-headline-sm">Sales</h2><p class="font-body text-body-sm text-light-on-surface-variant">Counted on the day the order was placed. Cancelled and rejected orders are not included.</p></div>
  <div class="grid grid-cols-2 xl:grid-cols-4 gap-gutter-md">
    <?php foreach ($tiles as [$label, [$amt, $n], $prevLabel, [$prev]]): ?>
      <div class="<?= $card ?>"><p class="font-label text-label-md text-light-on-surface-variant"><?= $label ?></p>
        <p class="font-headline text-headline-sm" style="overflow-wrap:anywhere"><?= money($amt) ?></p>
        <p class="font-body text-body-sm text-light-on-surface-variant"><?= orders_label($n) ?></p><p class="font-body text-body-sm text-light-on-surface-variant"><?= $prevLabel ?>: <?= money($prev) ?></p></div>
    <?php endforeach; ?>
  </div>
  <div class="grid grid-cols-1 xl:grid-cols-2 gap-gutter-md">
    <?php foreach ($charts as [$key, $label, $period, $unit, $bars, $prevUrl, $nextUrl]):
        $sum = array_sum(array_column($bars, 'amount')); $cnt = array_sum(array_column($bars, 'orders')); $ticks = sales_axis(max(array_column($bars, 'amount'))); $scale = $ticks ? end($ticks) : 1; ?>
      <div class="<?= $card ?> flex flex-col gap-gutter-sm" data-sales="<?= $key ?>">
        <div class="flex items-start justify-between gap-gutter-sm">
          <div class="min-w-0"><h3 class="font-headline text-label-lg"><?= $label ?>: <?= $period ?></h3><p class="font-body text-body-md"><strong><?= money($sum) ?></strong> <span class="text-light-on-surface-variant">from <?= orders_label($cnt) ?></span></p></div>
          <div class="flex gap-gutter-xs shrink-0"><?php $nav($prevUrl, 'chevron_left', "Previous $key"); $nav($nextUrl, 'chevron_right', "Next $key"); ?></div></div>
        <?php if (!$ticks): ?><p class="py-gutter-xl text-center font-body text-body-md text-light-on-surface-variant">No sales in <?= $period ?>.</p>
        <?php else: ?>
        <div class="chart" data-chart tabindex="0" role="group" aria-label="Sales in <?= $period ?>. Use the left and right arrow keys to read each <?= strtolower($unit) ?>.">
          <div class="chart-axis" aria-hidden="true"><?php foreach ($ticks as $t): ?><span style="bottom:<?= round($t / $scale * 100, 3) ?>%"><?= money_short($t) ?></span><?php endforeach; ?></div>
          <div class="chart-plot"><?php foreach ($ticks as $t): ?><i style="bottom:<?= round($t / $scale * 100, 3) ?>%"></i><?php endforeach; ?>
            <?php foreach ($bars as $i => $b): ?><div class="chart-col" data-value="<?= money($b['amount']) ?>" data-name="<?= e($b['name'] . ' · ' . orders_label($b['orders'])) ?>"><b style="height:<?= round($b['amount'] / $scale * 100, 3) ?>%"></b><?php if ($unit === 'Month' || $i === 0 || ($i + 1) % 5 === 0 && $i < 30): ?><span aria-hidden="true"><?= $b['label'] ?></span><?php endif; ?></div><?php endforeach; ?>
            <div class="chart-tip" data-chart-tip role="status" hidden><strong></strong><span></span></div></div></div>
        <details class="font-body text-body-sm"><summary class="cursor-pointer text-light-primary font-semibold w-fit py-1">Show as a table</summary>
          <table class="w-full mt-gutter-xs tabular-nums"><thead><tr class="text-left text-light-on-surface-variant"><th class="py-1 font-semibold"><?= $unit ?></th><th class="py-1 font-semibold text-right">Orders</th><th class="py-1 font-semibold text-right">Sales</th></tr></thead><tbody>
            <?php foreach ($bars as $b): if (!$b['orders']) continue; ?><tr class="border-t border-light-outline-variant"><td class="py-1"><?= $b['name'] ?></td><td class="py-1 text-right"><?= $b['orders'] ?></td><td class="py-1 text-right"><?= money($b['amount']) ?></td></tr><?php endforeach; ?></tbody></table></details>
        <?php endif; ?></div>
    <?php endforeach; ?>
  </div>
  <div class="<?= $card ?>" data-top-products><h3 class="font-headline text-label-lg">Best-selling products in <?= $year->format('Y') ?></h3><p class="font-body text-body-sm text-light-on-surface-variant mb-gutter-sm">By product price, before coupons and delivery charges.</p>
    <?php if (!$top): ?><p class="font-body text-body-md text-light-on-surface-variant">No sales in <?= $year->format('Y') ?>.</p><?php endif; ?>
    <ul class="flex flex-col gap-gutter-sm"><?php foreach ($top as $p): ?><li>
      <div class="flex justify-between gap-gutter-md font-body text-body-md"><span class="min-w-0" style="overflow-wrap:anywhere"><?= e($p['name']) ?></span><span class="shrink-0 tabular-nums"><strong><?= money($p['amount']) ?></strong> <span class="text-light-on-surface-variant">· <?= (int)$p['qty'] ?> sold</span></span></div>
      <div class="chart-row" aria-hidden="true"><b style="width:<?= round($p['amount'] / $topMax * 100, 2) ?>%"></b></div></li><?php endforeach; ?></ul></div>
</section>
<script src="/assets/js/admin-charts.js" defer></script>
