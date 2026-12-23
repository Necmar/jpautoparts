<?php if (!defined('JP')) exit;
$q = str('q'); $year = (int) str('year'); $make = str('make'); $model = str('model'); $engine = $model ? str('engine') : ''; $any = str('any') === '1'; $sort = str('sort'); $pg = max(1, min(500, (int) str('page'))); $per = 40;
$start = !$cat && !$q && !$make && !$model && $pg === 1 && !$sort;
$w = []; $a = []; $car = trim(($year ?: '') . " $make $model"); $undated = 0;
foreach (array_slice(preg_split('/\s+/', strtoupper($q), -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $x) { $w[] = "hay LIKE ? ESCAPE '\\'"; $a[] = '%' . addcslashes($x, '%_\\') . '%'; }
if (sample()) { /* example products are not tied to a vehicle */ }
elseif ($model) {
  $md = vehicle_models($make, $model); $w[] = $md ? 'md IN (' . implode(',', array_fill(0, count($md), '?')) . ')' : '0'; $a = [...$a, ...$md];
} elseif ($make) { $w[] = 'mk=? COLLATE NOCASE'; $a[] = $make; }
$count = function ($w, $a) { return (int) (rows('SELECT COUNT(*) n FROM parts' . ($w ? ' WHERE ' . implode(' AND ', $w) : ''), $a)[0]['n'] ?? 0); };
if ($cat) { $w[] = 'cat=?'; $a[] = $cat; }
if ($year && $model && !sample()) {
  $undated = $count([...$w, 'yf IS NULL'], $a);
  if ($any) $w[] = '(yf IS NULL OR (yf<=? AND yt>=?))'; else $w[] = 'yf<=? AND yt>=?';
  array_push($a, $year, $year);
}
$total = $count($w, $a); $last = max(1, (int) ceil($total / $per)); $pg = min($pg, $last);
$order = ['price' => price_sql(), 'price-high' => price_sql() . ' DESC'][$sort] ?? ($q || $model ? 'yf IS NULL, cat, title' : 'title');
$list = rows('SELECT * FROM parts' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY $order, id LIMIT $per OFFSET " . ($pg - 1) * $per, $a);
$keep = ['q' => $q, 'year' => $year, 'make' => $make, 'model' => $model, 'engine' => $engine, 'any' => $any ? '1' : '', 'sort' => $sort];
$self = $cat ? "/parts/$cat" : '/parts'; $name = $cat ? CATS[$cat][0] : 'Parts';
$title = $car ? "$name for $car" : ($q ? "Results for “{$q}”" : ($cat ? $name : 'All parts'));
head("$title | JP Auto Parts Toronto", ($cat || $car ? "$title" : 'Auto parts') . ', wholesale from JP Auto Parts in Toronto. Build a list, send it to the sales desk and we confirm price and fit.', url($self, ['make' => $model || $q ? '' : $make, 'page' => $pg > 1 ? $pg : '']),
  $cat ? ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Parts', 'item' => base() . '/parts'], ['@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => base() . $self]]] : null, $cat && $cat !== 'other' ? $cat : 'engine-cooling');
if ($start) {
  band('Parts', 'Choose a product group, or search by vehicle, VIN or part number.'); ?>
<div class="wrap shop">
<?php lookup(); ?>
<h2 class="sub">Product groups</h2>
<?php group_tiles(); ?>
<h2 class="sub">Makes</h2>
<ul class="makes">
<?php $main = ['Acura','Audi','BMW','Buick','Cadillac','Chevrolet','Chrysler','Dodge','Ford','GMC','Honda','Hyundai','Infiniti','Jeep','Kia','Lexus','Lincoln','Mazda','Mercedes-Benz','MINI','Mitsubishi','Nissan','Porsche','Ram','Subaru','Suzuki','Tesla','Toyota','Volkswagen','Volvo']; $li = fn($m) => '<li><a href="' . e(url('/parts', ['make' => $m])) . '">' . e($m) . '</a></li>'; echo implode('', array_map($li, $main)); ?>
</ul>
<details class="more"><summary>All other makes</summary><ul class="makes"><?= implode('', array_map($li, array_diff(array_keys(vehicles()), $main))) ?></ul></details>
</div>
<?php foot(); return; }
band($title, $engine ? "Engine: $engine" : '', '<p class="crumb"><a href="/parts">Parts</a></p>'); ?>
<div class="wrap shop">
<div class="strip"><?php finder($year, $make, $model, $cat, $engine); ?></div>
<div class="cols">
<aside><details open><summary>Product groups</summary><ul>
<li><a href="<?= e(url('/parts', ['page' => ''] + $keep)) ?>"<?= $cat ? '' : ' aria-current="page"' ?>>All product groups</a></li>
</ul>
<?php foreach (DEPTS as [$dept, $in]) { echo '<b>' . e($dept) . '</b><ul>'; foreach ($in as $k) echo '<li><a href="' . e(url("/parts/$k", $keep)) . '"' . ($k === $cat ? ' aria-current="page"' : '') . '>' . e(CATS[$k][0]) . '</a></li>'; echo '</ul>'; } ?></details></aside>
<div>
<?php if (!db()) { ?>
<div class="empty"><h2>Ask the sales desk</h2><p><?= $car ? 'Send us the parts you need for the ' . e($car) . '. We answer with price and availability.' : 'Send us part numbers or a description. We answer with price and availability.' ?></p><p><a class="btn" href="/request">Request a price</a> <a class="btn plain" href="tel:+14163985555">Call <?= PHONE ?></a></p></div>
<?php } elseif (!$list) { ?>
<div class="empty"><h2>Nothing listed for this search</h2><p><?= $car ? 'That does not mean we can’t get it. Many parts in our list have no vehicle printed with them.' : 'Check the part number, or try one word such as “alternator”.' ?> Call <a href="tel:+14163985555"><?= PHONE ?></a> or <a href="/request">send us a request</a>.</p></div>
<?php } else { ?>
<div class="meta"><p><?= number_format($total) . ($total === 1 ? ' part' : ' parts') ?></p><form action="<?= $self ?>"><?php foreach ($keep as $k => $v) if ($k !== 'sort' && $v) echo '<input type="hidden" name="' . $k . '" value="' . e($v) . '">'; ?><label for="sort">Sort by</label><select id="sort" name="sort"><option value="">Name</option><option value="price"<?= $sort === 'price' ? ' selected' : '' ?>>Lowest price</option><option value="price-high"<?= $sort === 'price-high' ? ' selected' : '' ?>>Highest price</option></select><noscript><button>Sort</button></noscript></form></div>
<?php part_rows($list); ?>
<?php if ($last > 1) { ?><nav class="pages" aria-label="Pages"><?php if ($pg > 1) echo '<a class="btn plain" rel="prev" href="' . e(url($self, ['page' => $pg - 1] + $keep)) . '">Previous</a>'; ?><span>Page <?= $pg ?> of <?= number_format($last) ?></span><?php if ($pg < $last) echo '<a class="btn plain" rel="next" href="' . e(url($self, ['page' => $pg + 1] + $keep)) . '">Next</a>'; ?></nav><?php } } ?>
<?php if ($undated && !$any) echo '<p class="note">' . number_format($undated) . ' more ' . ($undated === 1 ? 'part names' : 'parts name') . ' this model without a year. <a href="' . e(url($self, ['any' => '1'] + $keep)) . '">Show those too</a></p>'; ?>
<?php if ($car && $list && !sample()) echo '<p class="note">Matches come from the vehicle and years in our price list. ' . ($engine ? 'The list is not split by engine. We check the parts against your ' . e($engine) . ' before you order.' : 'Engine, trim and side can still differ, so we confirm the fit before you order.') . '</p>'; ?>
</div>
</div>
</div>
<?php foot();
