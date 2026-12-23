<?php
if (!defined('JP')) exit;
/* Price levels, own discounts, cost prices and the minimum margin.
   Cost, profit and margin are for admins only. Never print them on a page for visitors or customers. */
const COST_FILE = 'costs.sqlite';
/* example numbers until the real ones are filled in: cost in % of the list price, then the discount of the three levels */
const EXAMPLE_PRICING = ['brakes' => [55, 15, 20, 28], 'suspension' => [58, 15, 20, 25], 'steering' => [56, 15, 20, 25], 'wheel-bearings' => [60, 12, 18, 22], 'engine-cooling' => [62, 10, 15, 20], 'fuel-system' => [64, 10, 14, 18],
  'exhaust' => [60, 12, 18, 22], 'filters' => [50, 20, 28, 35], 'drivetrain' => [66, 8, 12, 16], 'alternators-starters' => [68, 8, 11, 14], 'sensors-ignition' => [57, 15, 20, 25], 'lighting' => [55, 15, 20, 28],
  'body-windows' => [58, 12, 18, 24], 'ac-heating' => [65, 8, 12, 17], 'other' => [60, 10, 15, 20]];
const EXAMPLE_MAIL = 'garage@example.com';

function pricing_tables($db) {
  if ($db->query('PRAGMA user_version')->fetchColumn() >= 2) return;
  $db->exec('BEGIN IMMEDIATE');
  try {
    if ($db->query('PRAGMA user_version')->fetchColumn() < 2) {
      $db->exec("ALTER TABLE customers ADD COLUMN level INT DEFAULT 0; ALTER TABLE orders ADD COLUMN costs TEXT DEFAULT ''; DELETE FROM discounts WHERE pct=0;
        CREATE TABLE levels(id INTEGER PRIMARY KEY, name TEXT); CREATE TABLE level_pct(lid INT, cat TEXT, pct REAL, PRIMARY KEY(lid,cat));
        CREATE TABLE margins(cat TEXT PRIMARY KEY, min REAL, cost REAL, avg REAL); CREATE TABLE settings(k TEXT PRIMARY KEY, v TEXT);
        INSERT INTO levels VALUES(1,'Garage'),(2,'Volume'),(3,'Reseller');");
      $l = $db->prepare('INSERT INTO level_pct VALUES(?,?,?)'); $m = $db->prepare('INSERT INTO margins VALUES(?,20,?,NULL)');
      foreach (EXAMPLE_PRICING as $k => $x) { $m->execute([$k, $x[0]]); foreach ([1, 2, 3] as $i) $l->execute([$i, $k, $x[$i]]); }
      $db->exec('PRAGMA user_version=2');
    }
    $db->exec('COMMIT');
  } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
function setting($k, $v = null) { if ($v !== null) q('REPLACE INTO settings VALUES(?,?)', [$k, $v]); return one('SELECT v FROM settings WHERE k=?', [$k])['v'] ?? ''; }
function pct($n) { return rtrim(rtrim(number_format($n, 2), '0'), '.') . '%'; }
function cat_name($k) { return CATS[$k][0] ?? $k; }

/* discounts: an own discount of the customer goes before the discount of the level */
function levels() { static $l; return $l ??= array_column(q('SELECT * FROM levels ORDER BY id')->fetchAll(), 'name', 'id'); }
function level_pcts($id) { return array_map('floatval', array_column(q('SELECT cat,pct FROM level_pct WHERE lid=?', [$id])->fetchAll(), 'pct', 'cat')); }
function own_discounts($cid) { return array_map('floatval', array_column(q('SELECT cat,pct FROM discounts WHERE cid=?', [$cid])->fetchAll(), 'pct', 'cat')); }
function discounts($c) { return array_filter(array_replace(level_pcts($c['level']), own_discounts($c['id'])), fn($p) => $p > 0); }
function my_discounts() { static $d; return $d ??= ($c = buyer() ?? viewing()) ? discounts($c) : []; }

/* cost: from the uploaded file, else an estimate per product group */
function has_costs() {
  static $on; if ($on !== null) return $on; $f = data_dir() . '/' . COST_FILE;
  if (!is_file($f) || !db()) return $on = false;
  try { db()->exec('ATTACH ' . db()->quote($f) . ' AS cst'); db()->query('SELECT cost FROM cst.costs LIMIT 1'); return $on = true; } catch (Throwable $e) { error_log('JP costs: ' . $e->getMessage()); return $on = false; }
}
function margins() {
  static $m; if ($m) return $m; $m = [];
  if (acc()) foreach (q('SELECT * FROM margins')->fetchAll() as $r) $m[$r['cat']] = ['min' => $r['min'] === null ? null : (float) $r['min'], 'est' => (float) $r['cost'], 'cost' => (float) (has_costs() ? $r['avg'] ?? $r['cost'] : $r['cost'])];
  foreach (CATS as $k => $_) $m[$k] ??= ['min' => null, 'est' => 60.0, 'cost' => 60.0];
  return $m;
}
/* [cost in cents, true when it is a real cost price] */
function cost_of($r) {
  static $s;
  if (has_costs()) { $s ??= db()->prepare('SELECT cost FROM cst.costs WHERE brand=? AND pn=?'); $s->execute([$r['brand'], $r['pn']]); $c = $s->fetchColumn(); $s->closeCursor(); if ($c !== false) return [(int) $c, true]; }
  return [(int) round($r['price'] * (margins()[$r['cat']]['est'] ?? 60) / 100), false];
}
/* the lowest price that keeps the minimum margin, never above the list price */
function floor_price($r) { $m = margins()[$r['cat']]['min'] ?? null; return $m === null ? 0 : min((int) $r['price'], (int) ceil(round(cost_of($r)[0] / (1 - $m / 100), 4))); }
function net_at($r, $p) { return $p > 0 ? max((int) round($r['price'] * (100 - $p) / 100), floor_price($r)) : (int) $r['price']; }
function net($r) { return net_at($r, my_discounts()[$r['cat']] ?? 0); }

/* a customer can hide the own prices, for example when someone looks at the screen. Orders always get the own prices. */
function hidden() { return buyer() && ($_COOKIE['jp-hide'] ?? '') === '1'; }
function shown($r) { return hidden() ? (int) $r['price'] : net($r); }
function price_tag($r) { $n = shown($r); return '<span class="price">' . money($n) . ($n < $r['price'] ? '<small>List ' . money($r['price']) . '</small>' : '') . '</span>'; }
function given($n, $list) { $p = $list > 0 ? (1 - $n / $list) * 100 : 0; return pct(abs($p - round($p)) < .06 ? round($p) : round($p, 1)); }
/* sort on the price this person pays */
function price_sql() {
  $s = ''; if (!hidden()) foreach (my_discounts() as $k => $p) if (isset(CATS[$k])) {
    $m = margins()[$k]; $pay = 'price*' . (float) (100 - $p) . '/100.0'; $est = "price*$m[est]/100.0";
    if ($m['min'] !== null) $pay = "MAX($pay,MIN(price," . (has_costs() ? "COALESCE((SELECT c.cost FROM cst.costs c WHERE c.brand=parts.brand AND c.pn=parts.pn),$est)" : $est) . '/' . (1 - $m['min'] / 100) . '))';
    $s .= " WHEN '$k' THEN $pay";
  }
  return $s ? "(CASE cat$s ELSE price END)" : 'price';
}
/* what a customer sees as "up to": without real cost prices we know the highest discount per group */
function top_discounts() {
  $o = []; foreach (my_discounts() as $k => $p) { $m = margins()[$k]; if (!has_costs() && $m['min'] !== null) $p = min($p, floor(max(0, 100 - $m['est'] / (1 - $m['min'] / 100)) * 10) / 10); if ($p > 0) $o[$k] = $p; }
  return $o;
}

/* for a list price of 100: what the customer pays, the profit and the margin. site.js does the same. */
function per_hundred($ask, $cost, $min) {
  $floor = $min === null || $ask <= 0 ? 0 : min(100, $cost / (1 - $min / 100)); $held = 100 - $ask < $floor - .001; $pay = $held ? $floor : 100 - $ask;
  return ['pay' => $pay, 'profit' => $pay - $cost, 'margin' => $pay > 0 ? round(($pay - $cost) / $pay * 100) : null, 'held' => $held];
}
function usd($n) { return ($n < 0 ? '-' : '') . '$' . number_format(abs($n), 2); }
/* gold when the minimum stops the price, red when there is a loss */
function margin_tag($m, $held, $loss) { $t = $m === null ? 'Loss' : ($loss ? $m . '% loss' : $m . '%' . ($held ? ' min' : '')); return $held || $loss ? '<span class="mg' . ($loss ? ' loss' : '') . '">' . $t . '</span>' : $t; }

/* cost at the moment of the order, one row for each line: [cost, real, asked discount]. Kept apart from the lines the customer gets. */
function line_costs($lines, $d) {
  return array_map(function ($x) use ($d) {
    $r = $x['p'] === null ? null : rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$x['b'], $x['n']])[0] ?? null; if (!$r) return null;
    [$c, $real] = cost_of($r); return [$c, $real, $d[$r['cat']] ?? 0];
  }, $lines);
}
function order_profit($o) {
  $l = json_decode($o['lines'], true) ?: []; $c = json_decode($o['costs'] ?? '', true); $c = is_array($c) ? $c : []; $s = ['list' => 0, 'pay' => 0, 'cost' => 0, 'est' => 0, 'known' => 0, 'full' => 0, 'miss' => 0];
  foreach ($l as $i => $x) if ($x['p'] !== null) { $s['full'] += $x['l'] * $x['q']; if (!isset($c[$i])) $s['miss']++; }
  foreach ($l as $i => $x) if ($x['p'] !== null && isset($c[$i])) { $s['list'] += $x['l'] * $x['q']; $s['pay'] += $x['p'] * $x['q']; $s['cost'] += $c[$i][0] * $x['q']; $s['known']++; if (!$c[$i][1]) $s['est']++; }
  $s['profit'] = $s['pay'] - $s['cost']; $s['margin'] = $s['pay'] ? (int) round($s['profit'] / $s['pay'] * 100) : 0; return [$l, $c, $s];
}

/* average cost per product group in % of the list price, for the admin pages */
function refresh_costs() {
  $dir = data_dir(); q('UPDATE margins SET avg=NULL'); if (!is_file("$dir/" . COST_FILE) || !is_file("$dir/" . DB_FILE)) return;
  $db = new PDO("sqlite:$dir/" . DB_FILE); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $db->exec('ATTACH ' . $db->quote("$dir/" . COST_FILE) . ' AS cst');
  $est = 'CASE p.cat'; foreach (q('SELECT cat,cost FROM margins')->fetchAll() as $r) if (isset(CATS[$r['cat']])) $est .= " WHEN '$r[cat]' THEN " . (float) $r['cost']; $est .= ' ELSE 60 END';
  foreach ($db->query("SELECT p.cat, SUM(COALESCE(c.cost, p.price*($est)/100.0))*100.0/SUM(p.price) a FROM parts p LEFT JOIN cst.costs c ON c.brand=p.brand AND c.pn=p.pn GROUP BY p.cat HAVING COUNT(c.cost)>0 AND SUM(p.price)>0")->fetchAll(PDO::FETCH_ASSOC) as $r) q('UPDATE margins SET avg=? WHERE cat=?', [round($r['a'], 2), $r['cat']]);
  setting('cost-count', (string) $db->query('SELECT COUNT(*) FROM parts p JOIN cst.costs c ON c.brand=p.brand AND c.pn=p.pn')->fetchColumn());
}
function bare($s) { return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $s)); }
function cents($s) {
  $s = preg_replace('/[^\d.,-]/', '', (string) $s); if ($s === '') return null;
  $s = !str_contains($s, '.') && preg_match('/,\d{1,2}$/', $s) ? str_replace(',', '.', $s) : str_replace(',', '', $s);
  return is_numeric($s) && $s >= 0 && $s < 1000000 ? (int) round($s * 100) : null;
}
/* CSV with a part number, a cost price and if possible the brand. Returns an error text or ''. */
function use_costs($f) {
  @set_time_limit(180); @ini_set('memory_limit', '256M'); $dir = data_dir(); $h = fopen($f, 'r'); $first = (string) fgets($h);
  if (str_starts_with($first, 'PK')) return 'This is an Excel file. Choose “Save as” and then CSV in Excel, and upload that file.';
  $first = preg_replace('/^\xEF\xBB\xBF/', '', $first); $sep = ','; foreach ([';', "\t"] as $s) if (substr_count($first, $s) > substr_count($first, $sep)) $sep = $s;
  $head = str_getcsv(rtrim($first), $sep, '"', ''); $n = count($head); $col = ['b' => $n > 2 ? 0 : null, 'n' => $n > 2 ? 1 : 0, 'c' => $n - 1]; $title = (bool) preg_match('/cost|number|part/i', $first) && cents(end($head)) === null;
  if ($title) foreach ($head as $i => $t) { if (preg_match('/cost/i', $t)) $col['c'] = $i; elseif (preg_match('/number|sku|^pn$/i', $t)) $col['n'] = $i; elseif (preg_match('/brand|^line/i', $t)) $col['b'] = $i; }
  if ($n < 2) return 'Use a file with at least two columns: part number and cost price.';
  $map = []; foreach (rows('SELECT brand,pn FROM parts') as $r) $map[bare($r['pn'])][] = [$r['brand'], $r['pn']];
  $tmp = "$dir/costs.tmp"; @unlink($tmp); $db = new PDO("sqlite:$tmp"); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec('CREATE TABLE costs(brand TEXT, pn TEXT, cost INT, PRIMARY KEY(brand,pn)) WITHOUT ROWID'); $db->beginTransaction(); $put = $db->prepare('REPLACE INTO costs VALUES(?,?,?)');
  $ok = 0; $miss = []; $lost = 0; $row = $title ? fgetcsv($h, null, $sep, '"', '') : $head;
  while ($row !== false) {
    $c = cents($row[$col['c']] ?? ''); $pn = trim((string) ($row[$col['n']] ?? ''));
    if ($c !== null && $c > 0 && $pn !== '') {
      $hit = $map[bare($pn)] ?? []; $b = $col['b'] === null ? '' : bare($row[$col['b']] ?? '');
      if ($b !== '') $hit = array_filter($hit, fn($x) => bare($x[0]) === $b || bare(brand_name($x[0])) === $b);
      if (count($hit) === 1) { $hit = reset($hit); $put->execute([$hit[0], $hit[1], $c]); $ok++; } else { $lost++; if (count($miss) < 5) $miss[] = mb_substr($pn, 0, 30); }
    }
    $row = fgetcsv($h, null, $sep, '"', '');
  }
  $db->commit(); $db = null; fclose($h); @unlink($f);
  if (!$ok) { @unlink($tmp); return 'No part in this file has a cost price that we can place. The cost prices stay as they are.'; }
  rename($tmp, "$dir/" . COST_FILE); @chmod("$dir/" . COST_FILE, 0600); setting('cost-file', json_encode(['at' => time(), 'ok' => $ok, 'lost' => $lost, 'miss' => $miss])); refresh_costs(); return '';
}
/* the whole price list with an empty column for the cost price */
function cost_sheet() {
  @set_time_limit(180); header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="jp-cost-prices.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Brand', 'Part number', 'Description', 'List price', 'Cost price'], ',', '"', '');
  $safe = fn($s) => preg_match('/^[=+@\t]/', $s) ? "'$s" : $s;
  if (db()) foreach (db()->query('SELECT brand,pn,title,price' . (has_costs() ? ',(SELECT c.cost FROM cst.costs c WHERE c.brand=parts.brand AND c.pn=parts.pn) cost' : ',NULL cost') . ' FROM parts ORDER BY brand,pn') as $r) fputcsv($o, [$safe($r['brand']), $safe($r['pn']), $safe($r['title']), number_format($r['price'] / 100, 2, '.', ''), $r['cost'] === null ? '' : number_format($r['cost'] / 100, 2, '.', '')], ',', '"', '');
  exit;
}

/* numbers from a form: ['' or not filled in => null], false when it is no number in the range */
function percent($v, $max = 100) { $v = str_replace([',', '%', ' '], ['.', '', ''], is_string($v) ? $v : ''); return $v === '' ? null : (is_numeric($v) && $v >= 0 && $v <= $max ? round((float) $v, 2) : false); }
/* the pages for prices. Login and origin are checked in handle_admin(). Returns an error text, or null when the path is not ours. */
function handle_pricing($path) {
  if ($path === 'admin/levels') {
    $p = []; $m = []; $names = [];
    foreach (levels() as $i => $_) { $names[$i] = is_string($_POST['name'][$i] ?? null) ? trim(mb_substr(preg_replace('/\p{C}+/u', '', $_POST['name'][$i]), 0, 30)) : ''; if ($names[$i] === '') return 'Not saved. Give every level a name.'; }
    foreach (CATS as $k => $x) {
      foreach ($names as $i => $n) { $v = percent($_POST['l'][$i][$k] ?? ''); if ($v === false) return "Not saved. A discount is a number from 0 to 100. Check $x[0], $n."; $p[$i][$k] = $v ?? 0; }
      $v = percent($_POST['m'][$k] ?? '', 90); if ($v === false) return "Not saved. The minimum margin is a number from 0 to 90. Check $x[0]."; $m[$k] = $v;
    }
    acc()->beginTransaction();
    foreach ($names as $i => $n) { q('UPDATE levels SET name=? WHERE id=?', [$n, $i]); foreach ($p[$i] as $k => $v) q('REPLACE INTO level_pct VALUES(?,?,?)', [$i, $k, $v]); }
    foreach ($m as $k => $v) { q('INSERT OR IGNORE INTO margins VALUES(?,NULL,60,NULL)', [$k]); q('UPDATE margins SET min=? WHERE cat=?', [$v, $k]); }
    acc()->commit(); go('/admin/levels?ok=levels');
  }
  if ($path === 'admin/costs') {
    if (($_POST['do'] ?? '') === 'drop') { @unlink(data_dir() . '/' . COST_FILE); refresh_costs(); go('/admin/prices?ok=dropped#costs'); }
    $c = []; foreach (CATS as $k => $x) { $v = percent($_POST['c'][$k] ?? ''); if (!$v) return "Not saved. The cost is a number from 1 to 100. Check $x[0]."; $c[$k] = $v; }
    acc()->beginTransaction(); foreach ($c as $k => $v) { q('INSERT OR IGNORE INTO margins VALUES(?,NULL,60,NULL)', [$k]); q('UPDATE margins SET cost=? WHERE cat=?', [$v, $k]); } acc()->commit();
    setting('estimates', 'own'); refresh_costs(); go('/admin/prices?ok=estimates#costs');
  }
  if ($path === 'admin/example') { if ($c = one('SELECT id FROM customers WHERE email=?', [EXAMPLE_MAIL])) { foreach (q('SELECT no FROM invoices WHERE cid=?', [$c['id']])->fetchAll() as $i) @unlink(data_dir() . "/invoices/$i[no].pdf"); foreach (q('SELECT no FROM credits WHERE cid=?', [$c['id']])->fetchAll() as $i) @unlink(data_dir() . "/invoices/$i[no].pdf"); q('DELETE FROM events WHERE oid IN (SELECT id FROM orders WHERE cid=?)', [$c['id']]); foreach (['orders', 'invoices', 'credits', 'discounts', 'sessions', 'tokens'] as $t) q("DELETE FROM $t WHERE cid=?", [$c['id']]); q('DELETE FROM customers WHERE id=?', [$c['id']]); } go('/admin/customers?ok=removed'); }
  return null;
}
/* once, on the demo site only: one customer and one order to show how the prices work */
function seed_example() {
  if (!demo() || sample() || setting('example') !== '') return; setting('example', '1');
  if (one('SELECT id FROM customers WHERE email=?', [EXAMPLE_MAIL])) return;
  q("INSERT INTO customers(email,business,name,phone,address,status,note,created,level) VALUES(?,'Example Garage','Example','416-555-0100','1 Example Street
Toronto, ON','active','Example to show how the prices work. You can remove it.',?,1)", [EXAMPLE_MAIL, time()]);
  $c = one('SELECT * FROM customers WHERE email=?', [EXAMPLE_MAIL]); q("INSERT INTO discounts VALUES(?,'brakes',20),(?,'alternators-starters',25)", [$c['id'], $c['id']]);
  $d = discounts($c); $l = []; $sum = 0;
  foreach ([['BDX', 'CFC465AK2', 2], ['ROT', 'CB575188', 2], ['BAW', 'BES2943R', 4], ['TSA', 'TA11176', 1]] as [$b, $n, $q]) if ($r = rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$b, $n])[0] ?? null) { $p = net_at($r, $d[$r['cat']] ?? 0); $l[] = ['b' => $b, 'n' => $n, 'd' => $r['title'], 'q' => $q, 'l' => (int) $r['price'], 'p' => $p]; $sum += $q * $p; }
  if ($l) q("INSERT INTO orders(ref,cid,at,status,po,delivery,car,note,total,open,lines,costs) VALUES('JPO-EXAMPLE',?,?,'confirmed','','Pick up at the shop','','This is an example order.',?,0,?,?)", [$c['id'], time(), $sum, json_encode($l), json_encode(line_costs($l, $d))]);
}
