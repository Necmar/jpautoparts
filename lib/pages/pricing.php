<?php if (!defined('JP') || !is_admin()) exit;
/* the parts of the admin pages that show cost, profit and margin */
function estimate_note() {
  if (setting('estimates') === '' && !has_costs()) return 'The cost prices are made-up examples, so the profit is an example too.';
  return has_costs() ? '' : 'The cost prices are your own estimates per product group.';
}
function pct_input($name, $label, $v, $more = '') { return '<span class="pc"><input name="' . $name . '" aria-label="' . e($label) . '" inputmode="decimal" autocomplete="off" value="' . e($v) . '" ' . $more . '> %</span>'; }
/* what was typed goes before what is saved, so nothing is lost after an error */
function typed($v, $saved) { return $_SERVER['REQUEST_METHOD'] === 'POST' ? (is_string($v) ? $v : '') : ($saved === null ? '' : +$saved); }

function discount_table($c) {
  $own = $c ? own_discounts($c['id']) : []; $lv = (int) ($_POST['level'] ?? $c['level'] ?? 0); $all = []; foreach (levels() as $i => $n) $all[$i] = level_pcts($i); ?>
<h2>Discounts</h2><p>Choose a price level first. Fill in a discount only where this customer gets something else.</p>
<div class="lvl"><div><label for="c-l">Price level</label><select id="c-l" name="level" data-levels="<?= e(json_encode((object) $all)) ?>"><option value="0">No level</option><?php foreach (levels() as $i => $n) echo "<option value=\"$i\"" . ($i === $lv ? ' selected' : '') . '>' . e($n) . '</option>'; ?></select></div><p id="sum" role="status"></p></div>
<p class="soft">Amounts are for a part with a list price of $100.</p>
<table class="tab nums" id="disc"><thead><tr><th>Product group</th><th>Discount</th><th class="r">Customer pays</th><th class="r">Cost</th><th class="r">Profit</th><th class="r">Margin</th></tr></thead><tbody>
<?php foreach (group_links() as $k => $n) { $m = margins()[$k]; $v = typed($_POST['d'][$k] ?? null, $own[$k] ?? null); $base = $all[$lv][$k] ?? 0; $x = per_hundred($v === '' ? $base : (float) $v, $m['cost'], $m['min']);
echo '<tr data-k="' . $k . '" data-cost="' . $m['cost'] . '" data-min="' . $m['min'] . '"><td class="lead">' . e($n) . '</td><td data-l="Discount"><span class="own">' . pct_input("d[$k]", "Discount on $n", $v, 'placeholder="' . $base . '"') . '<button type="button" class="link" hidden></button></span></td><td class="r p" data-l="Customer pays">' . usd($x['pay']) . '</td><td class="r soft" data-l="Cost">' . usd($m['cost']) . '</td><td class="r w" data-l="Profit">' . usd($x['profit']) . '</td><td class="r" data-l="Margin"><span class="m">' . $x['margin'] . '%</span></td></tr>'; } ?>
</tbody></table>
<p class="soft">With “min” the price stops at the minimum margin from <a href="/admin/levels">Price levels</a>, even if the discount is higher. <?= estimate_note() ?></p>
<?php }

function levels_page($error) { ?>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<h1>Price levels</h1><p class="intro">Set the discounts once per level and give each customer a level. Next to every discount you see the margin it leaves.</p>
<form class="edit" method="post" action="/admin/levels"><?= csrf() ?>
<div class="lvl"><?php foreach (levels() as $i => $n) echo '<div><label for="n' . $i . '">Name of level ' . $i . '</label><input id="n' . $i . '" name="name[' . $i . ']" maxlength="30" value="' . e(typed($_POST['name'][$i] ?? null, null) ?: $n) . '"></div>'; ?></div>
<table class="tab nums" id="lev"><thead><tr><th>Product group</th><?php foreach (levels() as $n) echo '<th>' . e($n) . '</th>'; ?><th>Minimum margin</th></tr></thead><tbody>
<?php $all = []; foreach (levels() as $i => $n) $all[$i] = level_pcts($i);
foreach (group_links() as $k => $g) { $m = margins()[$k]; echo '<tr data-cost="' . $m['cost'] . '"><td class="lead">' . e($g) . '</td>';
  foreach (levels() as $i => $n) echo '<td data-l="' . e($n) . '"><span class="own">' . pct_input("l[$i][$k]", "$g, discount for $n", typed($_POST['l'][$i][$k] ?? null, $all[$i][$k] ?? 0), 'data-lev') . '<span class="keep"></span></span></td>';
  echo '<td data-l="Minimum margin">' . pct_input("m[$k]", "$g, minimum margin", typed($_POST['m'][$k] ?? null, $m['min']), 'data-min') . '</td></tr>'; } ?>
</tbody></table>
<p class="soft">Leave the minimum margin empty if nothing may stop the price, not even a loss. <?= estimate_note() ?></p>
<div class="acts"><button class="btn">Save price levels</button></div></form>
<?php }

function check_page() {
  $cs = q("SELECT * FROM customers WHERE role='customer' ORDER BY business COLLATE NOCASE")->fetchAll(); $cid = (int) str('c'); $n = str('n'); $b = str('b'); $c = null; foreach ($cs as $x) if ((int) $x['id'] === $cid) $c = $x;
  $key = bare($n); $hit = strlen($key) > 2 ? rows("SELECT * FROM parts WHERE pn=? OR UPPER(REPLACE(REPLACE(REPLACE(REPLACE(pn,'-',''),' ',''),'.',''),'/',''))=? ORDER BY brand LIMIT 12", [$n, $key]) : []; $r = count($hit) === 1 ? $hit[0] : null; foreach ($hit as $x) if ($x['brand'] === $b) $r = $x; ?>
<h1>Price check</h1><p class="intro"><?= can('cost') ? 'See what a customer pays for a part, why, and what you keep. Move the discount to try another price. Nothing is saved.' : 'See what a customer pays for a part and why.' ?></p>
<div class="check"><div><form action="/admin/check">
<label for="ck-c">Customer</label><select id="ck-c" name="c"><option value="">No customer</option><?php foreach ($cs as $x) echo '<option value="' . $x['id'] . '"' . ($c === $x ? ' selected' : '') . '>' . e($x['business']) . '</option>'; ?></select>
<label for="ck-n">Part number</label><input id="ck-n" name="n" maxlength="40" value="<?= e($n) ?>" placeholder="CFC465AK2" autocapitalize="characters" spellcheck="false" required>
<button class="btn">Check price</button></form>
<?php $ask = $r && $c ? discounts($c)[$r['cat']] ?? 0 : 0; if ($r && can('cost')) { ?><label for="ck-d" class="try">Try a discount <output id="ck-o" for="ck-d"></output></label><input id="ck-d" type="range" min="0" max="100" step="1" value="<?= round($ask) ?>"><?php } ?></div>
<div><?php if (!$r) {
  if (count($hit) > 1) { echo '<h2>Which one do you mean?</h2><ul class="which">'; foreach ($hit as $x) echo '<li><a href="' . e(url('/admin/check', ['c' => $cid, 'b' => $x['brand'], 'n' => $x['pn']])) . '">' . e(part_no($x)) . '</a> ' . e($x['title']) . '</li>'; echo '</ul>'; }
  elseif ($n !== '') echo '<p>There is no part with the number ' . e($n) . ' in the price list.</p>';
  else echo '<p class="soft">Fill in a part number from the price list, such as <a href="' . e(url('/admin/check', ['c' => $cs[0]['id'] ?? '', 'b' => 'BDX', 'n' => 'CFC465AK2'])) . '">CFC465AK2</a>.</p>';
} else { [$cost, $real] = cost_of($r); $g = cat_name($r['cat']); $own = $c ? own_discounts($c['id'])[$r['cat']] ?? null : null; $m = margins()[$r['cat']];
  $why = !$c ? 'Without a customer the list price counts.' : ($own !== null ? "$c[business] has its own discount on $g: " . pct($own) . '.' : (isset(levels()[$c['level']]) ? "$c[business] follows the level " . levels()[$c['level']] . " for $g: " . pct($ask) . '.' : "$c[business] has no discount on $g."));
  if (!can('cost')) { $pay = net_at($r, $ask); echo '<p class="soft"><a href="' . e(part_url($r)) . '">' . e($r['title']) . '</a>, ' . e(part_no($r)) . '</p><h2>' . ($c ? e($c['business']) . ' pays ' : 'The price is ') . money($pay) . '.</h2>' . ($pay < $r['price'] ? '<p>The list price is ' . money($r['price']) . ', so the discount is ' . given($pay, $r['price']) . '.</p>' : '<p>That is the list price.</p>') . '<p>' . e($why) . ($ask > 0 && $pay > round($r['price'] * (100 - $ask) / 100) ? ' This part has a lowest price, so the discount is lower here.' : '') . '</p></div></div>'; return; }
  $v = ['list' => max(1, (int) $r['price']), 'cost' => $cost, 'floor' => floor_price($r), 'min' => $m['min'], 'ask' => $ask, 'why' => $why]; ?>
<div id="chk" data-v="<?= e(json_encode($v)) ?>"><p class="soft"><a href="<?= e(part_url($r)) ?>"><?= e($r['title']) ?></a>, <?= e(part_no($r)) ?></p><h2 id="ck-h" aria-live="polite"></h2>
<dl class="bars"><?php foreach (['list' => 'List price', 'disc' => 'Discount', 'pay' => 'Customer pays', 'cost' => 'Cost', 'win' => 'Profit'] as $k => $l) echo "<div><dt>$l</dt><dd class=\"track\" aria-hidden=\"true\"><span data-bar=\"$k\"></span></dd><dd data-n=\"$k\"></dd></div>"; ?></dl>
<h3>Why this price</h3><p id="ck-w"></p><p id="ck-r"></p><p id="ck-m"></p><p class="soft"><?= $real ? 'The cost price comes from your file.' : 'The cost price is an estimate: ' . pct($m['est']) . " of the list price for $g." ?></p></div>
<?php } ?></div></div>
<?php }

/* an order with cost and profit. Orders from before the cost prices show the plain table. */
function profit_table($o) {
  [$l, $c, $s] = order_profit($o); if (!$s['known']) { order_table($l, $o); return; } ?>
<p class="intro"><?= $s['profit'] < 0 ? 'You lose <b>' . money(-$s['profit']) . '</b> on this order.' : 'You keep <b>' . money($s['profit']) . "</b> on this order, a margin of <b>$s[margin]%</b>." ?> <?php if ($s['miss']) echo 'That is without ' . ($s['miss'] === 1 ? 'one part' : "$s[miss] parts") . ' that has no cost price.'; ?> The customer pays <?= money($o['total'] - (int) $o['fee']) ?> instead of <?= money($s['full']) ?> list<?= delivered($o) ? ' for the parts' : '' ?>.<?= one('SELECT c.id FROM credits c JOIN invoices i ON i.id=c.iid WHERE i.oid=?', [$o['id']]) ? ' The credit notes are not taken off this profit.' : '' ?></p>
<table class="tab"><thead><tr><th>Part</th><th class="r">Quantity</th><th class="r">List each</th><th class="r">Customer pays each</th><th class="r">Cost each</th><th class="r">Profit</th><th class="r">Margin</th></tr></thead><tbody>
<?php foreach ($l as $i => $x) { $k = $c[$i] ?? null; $t = '<td class="lead">' . ($k ? '<a href="' . e(url('/admin/check', ['c' => $o['cid'], 'b' => $x['b'], 'n' => $x['n']])) . '">' . e($x['d']) . '</a>' : e($x['d'])) . '<small>' . e(trim("$x[b] $x[n]")) . '</small></td><td class="r" data-l="Quantity">' . (int) $x['q'] . '</td>';
  if (!$k) { echo "<tr>$t" . '<td class="r" data-l="List each"></td><td class="r" data-l="Customer pays each">' . ($x['p'] === null ? 'On request' : money($x['p'])) . '</td><td class="r" data-l="Cost each"></td><td class="r" data-l="Profit"></td><td class="r" data-l="Margin"></td></tr>'; continue; }
  $win = $x['p'] - $k[0]; $m = $x['p'] ? (int) round($win / $x['p'] * 100) : null; $asked = (int) round($x['l'] * (100 - $k[2]) / 100); $held = empty($k[3]) && $k[2] > 0 && $x['p'] > $asked;
  $d = !empty($k[3]) ? 'Price changed' : ($held ? pct($k[2]) . ' asked, ' . given($x['p'], $x['l']) . ' given' : ($k[2] > 0 ? pct($k[2]) . ' off list' : 'List price'));
  echo "<tr>$t" . '<td class="r" data-l="List each">' . money($x['l']) . '</td><td class="r" data-l="Customer pays each"><span>' . money($x['p']) . "<small>$d</small></span></td>" . '<td class="r" data-l="Cost each">' . money($k[0]) . '</td><td class="r" data-l="Profit">' . usd($win * $x['q'] / 100) . '</td><td class="r" data-l="Margin"><span>' . margin_tag($m, $held, $win < 0) . '</span></td></tr>'; } ?>
</tbody><tfoot><?php if (delivered($o)) echo '<tr class="fee"><td class="lead">Delivery</td><td class="r"></td><td class="r"></td><td class="r" data-l="Customer pays">' . ($o['fee'] === null ? 'To fill in' : fee_text($o['fee'])) . '</td><td class="r"></td><td class="r"></td><td class="r"></td></tr>'; ?><tr><td class="lead">Total before tax<?= $o['open'] ? ', without the parts on request' : '' ?></td><td class="r"></td><td class="r" data-l="List"><?= money($s['full']) ?></td><td class="r" data-l="Customer pays"><?= money($o['total']) ?></td><td class="r" data-l="Cost"><?= money($s['cost']) ?></td><td class="r" data-l="Profit"><?= usd($s['profit'] / 100) ?></td><td class="r" data-l="Margin"><?= $s['margin'] ?>%</td></tr></tfoot></table>
<p class="soft">Prices and costs are fixed at the moment of the order.<?= $s['est'] ? ' The cost is an estimate for ' . ($s['est'] === $s['known'] ? 'all parts' : "$s[est] of $s[known] parts") . '.' : '' ?> The customer does not see cost, profit and margin.</p>
<?php }

function cost_box($error) { $i = json_decode(setting('cost-file'), true); $n = (int) setting('cost-count'); $all = rows('SELECT COUNT(*) n FROM parts')[0]['n'] ?? 0; ?>
<section id="costs"><h2>Cost prices</h2><p>Only admins see these. The website uses them for profit, margin and the lowest price.</p>
<?php if ($error) echo '<p class="ok bad" role="alert">' . e($error) . '</p>'; ?>
<div class="pair"><form class="buy" data-upload="costs" novalidate><?= csrf() ?><h3>Upload your cost prices</h3>
<p><?= has_costs() ? '<b>' . number_format($n) . ' of ' . number_format($all) . ' parts</b> have a real cost price' . ($i ? ', uploaded ' . date('M j, Y', $i['at']) : '') . '.' . (!empty($i['lost']) ? ' ' . number_format($i['lost']) . ($i['lost'] === 1 ? ' row does' : ' rows do') . ' not fit one part, such as ' . e(implode(', ', $i['miss'])) . '.' : '') : 'No real cost prices yet.' ?></p>
<p><a href="/admin/costs.csv">Download the list to fill in</a>, type the cost prices in the last column in Excel, save it as CSV and upload it here. A file with only a part number and a cost price works too.</p>
<label for="cf">File</label><input id="cf" name="file" type="file" accept=".csv,.txt"><p class="err" role="status"></p><button class="btn">Upload</button></form>
<form class="edit est" method="post" action="/admin/costs"><?= csrf() ?><h3>Estimate for the other parts</h3><p>Cost in % of the list price. <?= setting('estimates') === '' ? 'These are made-up examples.' : '' ?></p>
<div><?php foreach (group_links() as $k => $n) echo '<label>' . e($n) . pct_input("c[$k]", "$n, cost in percent of the list price", typed($_POST['c'][$k] ?? null, margins()[$k]['est'])) . '</label>'; ?></div>
<div class="acts"><button class="btn plain">Save estimates</button><?php if (has_costs()) echo '<button class="link" name="do" value="drop">Remove the uploaded cost prices</button>'; ?></div></form></div></section>
<?php }
