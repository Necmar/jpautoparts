<?php if (!defined('JP')) exit;
$r = rows('SELECT * FROM parts WHERE brand=? AND pn=?', [str('brand'), str('number')])[0] ?? null;
if (!$r) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$cn = CATS[$r['cat']][0]; $no = $r['brand'] . ' ' . $r['pn'];
$rel = sample() ? rows('SELECT * FROM parts WHERE cat=? AND id<>? LIMIT 5', [$r['cat'], $r['id']]) : ($r['md'] ? rows('SELECT * FROM parts WHERE cat=? AND md=? AND id<>? ORDER BY ABS(COALESCE(yf,0)-?) LIMIT 6', [$r['cat'], $r['md'], $r['id'], (int) $r['yf']]) : []);
head("$r[descr], $no | JP Auto Parts", "$r[descr], part number $no. " . money($r['price']) . ' plus tax at JP Auto Parts, Toronto. We confirm the fit before you order.', part_url($r),
  ['@type' => 'Product', 'name' => $r['descr'], 'mpn' => $r['pn'], 'category' => $cn, 'offers' => ['@type' => 'Offer', 'price' => number_format($r['price'] / 100, 2, '.', ''), 'priceCurrency' => 'CAD', 'url' => base() . part_url($r), 'seller' => ['@type' => 'Organization', 'name' => 'JP Auto Parts']]]); ?>
<div class="wrap shop">
<p class="crumb"><a href="/parts">Parts</a> / <a href="/parts/<?= $r['cat'] ?>"><?= e($cn) ?></a></p>
<div class="part product">
<img src="<?= pic($r) ?>" width="800" height="600" alt="">
<div><h1><?= e($r['descr']) ?></h1>
<table><tr><th>Part number</th><td><?= e($r['pn']) ?></td></tr><?php if (!sample()) echo '<tr><th>Brand code</th><td>' . e($r['brand']) . '</td></tr>'; ?><tr><th>Category</th><td><?= e($cn) ?></td></tr>
<?php if ($r['mk']) echo '<tr><th>Listed for</th><td>' . e(trim($r['mk'] . ' ' . ucwords(strtolower($r['md']), ' -')) . ($r['yf'] ? ", $r[yf] to $r[yt]" : '')) . '</td></tr>'; ?></table></div>
<div class="buy"><p class="price"><?= money($r['price']) ?></p><p>Canadian dollars, plus tax</p><p><b>Delivery within two days</b></p><p class="tp">Buying for a business? <a href="/trade">Ask for trade pricing</a></p><button class="btn" data-add="<?= e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['descr'], 'p' => (int) $r['price']])) ?>">Add to my list</button><p>We check fit and availability before you order. Questions? Call <a href="tel:+14163985555"><?= PHONE ?></a>.</p></div>
</div>
<?php if ($rel) { echo '<h2>More ' . e(lcfirst($cn) === 'aC & heating' ? $cn : lcfirst($cn)) . ' ' . ($r['md'] ? 'for the ' . e(trim($r['mk'] . ' ' . ucwords(strtolower($r['md']), ' -'))) : '') . '</h2>'; part_rows($rel); } ?>
</div>
<?php foot();
