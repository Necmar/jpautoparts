<?php
if (!defined('JP')) exit;
/* Orders: from a customer on the website, typed in by the sales desk, and changed afterwards. */
/* what happened with an order and who did it, for the admin only */
function note($oid, $what, $who = null) { q('INSERT INTO events(oid,at,who,what) VALUES(?,?,?,?)', [$oid, time(), $who ?? (me()['name'] ?: me()['email']), mb_substr($what, 0, 600)]); }
function order_ref($ref) { return one('SELECT o.*, c.email, c.name, c.business FROM orders o JOIN customers c ON c.id=o.cid WHERE ref=?', [$ref]); }
function line_of($r, $q, $d) { return ['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['title'], 'q' => $q, 'l' => (int) $r['price'], 'p' => net_at($r, $d[$r['cat']] ?? 0)]; }
function open_line($n, $q) { return ['b' => '', 'n' => $n, 'd' => 'Part number we check for you', 'q' => $q, 'l' => null, 'p' => null]; }
function lines_sum($l) { return array_sum(array_map(fn($x) => $x['p'] * $x['q'], $l)); }
function lines_open($l) { return count(array_filter($l, fn($x) => $x['p'] === null)); }

/* the list of a logged in customer, always with the prices from our own list */
function order_lines($d) {
  $in = json_decode((string) ($_POST['items'] ?? ''), true); $out = [];
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) {
    if (!is_array($x) || !is_string($x['n'] ?? null)) continue;
    $n = trim(preg_replace('/[^\w .\/+&-]/u', '', mb_substr($x['n'], 0, 40))); $b = is_string($x['b'] ?? null) ? mb_substr($x['b'], 0, 20) : ''; $q = max(1, min(999, (int) ($x['q'] ?? 1))); if ($n === '') continue;
    $r = $b !== '' ? rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$b, $n])[0] ?? null : null; $out[] = $r ? line_of($r, $q, $d) : open_line($n, $q);
  }
  return $out;
}
/* typed part numbers, one on each line: "CFC465AK2 2", "2 x CFC465AK2" or "BDX CFC465AK2 2". Returns the lines, or an error text. */
function typed_parts($text, $d) {
  $out = []; $find = fn($k) => strlen($k) < 3 ? [] : rows("SELECT * FROM parts WHERE UPPER(REPLACE(REPLACE(REPLACE(REPLACE(pn,'-',''),' ',''),'.',''),'/',''))=? ORDER BY brand LIMIT 12", [$k]);
  foreach (array_slice(array_filter(array_map('trim', preg_split('/\r?\n/', $text))), 0, 200) as $s) {
    $q = 1; if (preg_match('/^(\d{1,3})\s*(?:x|×|pcs?)\s+(.+)$/iu', $s, $m)) { $q = (int) $m[1]; $s = trim($m[2]); } elseif (preg_match('/^(.*?\S)(?:\s*[\t;,]\s*|\s+(?:x|×)?\s*|\s*×\s*)(\d{1,3})\s*(?:x|pcs?)?$/iu', $s, $m)) { $q = (int) $m[2]; $s = trim($m[1]); }
    $n = trim(preg_replace('/[^\w .\/+&-]/u', '', mb_substr($s, 0, 40))); if ($n === '') continue; if ($q < 1) return "Check the quantity of $n.";
    $hit = $find(bare($n)); if (!$hit && preg_match('/^(\S+)\s+(.+)$/', $n, $m)) $hit = array_values(array_filter($find(bare($m[2])), fn($r) => in_array(bare($m[1]), [bare($r['brand']), bare(brand_name($r['brand']))], true)));
    if (count($hit) > 1 && count(array_unique(array_column($hit, 'brand'))) === 1 && count($same = array_values(array_filter($hit, fn($r) => $r['pn'] === $n || str_ends_with($n, " $r[pn]")))) === 1) $hit = $same;
    if (count($hit) > 1) return "More than one brand has $n. Type one of these: " . implode(', ', array_map(fn($r) => "$r[brand] $r[pn]", $hit)) . '.';
    $out[] = $hit ? line_of($hit[0], $q, $d) : open_line($n, $q);
  }
  return $out;
}
/* puts the same parts together */
function merge_lines($l) { $o = []; foreach ($l as $x) { $k = "$x[b]|$x[n]"; if (isset($o[$k])) $o[$k]['q'] = min(999, $o[$k]['q'] + $x['q']); else $o[$k] = $x; } return array_values($o); }

/* an order that is not saved yet. $a: the delivery address, or null for pick up */
function draft_order($c, $lines, $d, $v, $a) {
  $sum = lines_sum($lines); $fee = $a ? delivery_fee($sum, $a['prov']) : 0;
  return ['id' => 0, 'ref' => 'JPO-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4)), 'cid' => $c['id'], 'at' => time(), 'status' => 'new', 'po' => $v['po'], 'delivery' => $v['get'], 'car' => $v['car'], 'note' => $v['note'], 'total' => $sum + (int) $fee, 'open' => lines_open($lines),
    'lines' => json_encode($lines), 'costs' => json_encode(line_costs($lines, $d)), 'ship' => $a ? ship_text($a) : '', 'prov' => $a['prov'] ?? '', 'fee' => $fee];
}
function save_order($o, $a) {
  $k = array_diff(array_keys($o), ['id']); q('INSERT INTO orders(' . implode(',', $k) . ') VALUES(' . implode(',', array_fill(0, count($k), '?')) . ')', array_map(fn($x) => $o[$x], array_values($k)));
  $id = (int) acc()->lastInsertId(); if ($a) q('UPDATE customers SET ship=? WHERE id=?', [json_encode($a), $o['cid']]); return $id;
}
/* the part of an email that shows the order */
function order_blocks($o) {
  $b = [['facts', ['Order' => $o['ref'], 'Your order number' => $o['po'], 'Delivery' => $o['delivery'], 'Deliver to' => str_replace("\n", ', ', $o['ship']), 'Vehicle or VIN' => $o['car']]], ['parts', json_decode($o['lines'], true) ?: [], order_totals($o)]];
  if ($o['note'] !== '') $b[] = ['quote', 'Message', $o['note']]; return $b;
}
function order_mail($c, $o, $title, $text) { return send_mail($c['email'], "$title, $o[ref]", letter($title, [['p', 'Hello' . ($c['name'] ? " $c[name]" : '') . ','], ['p', $text], ...order_blocks($o), ['button', 'View your order', base() . "/account/order?ref=$o[ref]"]]), EMAIL); }
function order_fields() { return ['po' => field('po', 40), 'get' => field('get', 60), 'car' => field('car', 140), 'note' => field('note', 2000, true)]; }

function handle_order() {
  $fail = fn($m, $f = '', $c = 422) => [$c, ['ok' => false, 'error' => $m, 'field' => $f]]; $m = buyer();
  if (!$m || !csrf_ok()) return $fail('You are logged out. Log in again, your list stays here.', '', 403);
  $d = my_discounts(); $lines = order_lines($d); if (!$lines) return $fail('Add a part to your list first.');
  if (!allowed('order ' . $m['id'], 30, 3600)) return $fail('You placed many orders in a short time. Call us at ' . PHONE . '.', '', 429);
  $v = order_fields(); $go = str_starts_with($v['get'], 'Deliver'); if (!$go && !str_starts_with($v['get'], 'Pick')) return $fail('Choose if we deliver or if you pick it up.', 'get'); $a = null;
  if ($go) { [$a, $err, $f] = ship_address() + [null, '', '']; if (!$a) return $fail($err, $f); }
  $o = draft_order($m, $lines, $d, $v, $a); $id = save_order($o, $a); note($id, 'Order placed on the website', $m['name'] ?: $m['business']);
  $b = order_blocks($o); $b[0][1] = ['Business' => $m['business'], 'Name' => $m['name'], 'Phone' => $m['phone'], 'Email' => $m['email']] + $b[0][1];
  if (!send_mail(LEAD_TO, "Order $o[ref], $m[business]", letter("New order from $m[business]", [...$b, ['button', 'Open the order', base() . "/admin/order?ref=$o[ref]"]]), $m['email'])) error_log("JP order: mail for $o[ref] was not accepted");
  $ok = order_mail($m, $o, 'We received your order', 'We check availability and fit and then confirm your order. You do not have to do anything now.');
  return [200, ['ok' => true, 'ref' => $o['ref'], 'mail' => $ok, 'order' => "/account/order?ref=$o[ref]"]];
}

/* an order by phone, typed in by the sales desk. Returns an error text, or the draft to show the prices first. */
function phone_order() {
  $c = one("SELECT * FROM customers WHERE id=? AND role='customer' AND status<>'blocked'", [(int) ($_POST['cid'] ?? 0)]); if (!$c) return 'Choose the customer first.';
  $d = discounts($c); $l = typed_parts(field('parts', 8000, true), $d); if (is_string($l)) return $l; if (!$l) return 'Fill in at least one part number.'; $l = merge_lines($l);
  $v = order_fields(); $a = null; if (str_starts_with($v['get'], 'Deliver')) { [$a, $err] = ship_address() + [null, '']; if (!$a) return $err; } else $v['get'] = 'Pick up at the shop';
  $o = draft_order($c, $l, $d, $v, $a); if (($_POST['do'] ?? '') !== 'place') return $o;
  $o['status'] = 'confirmed'; $id = save_order($o, $a); note($id, 'Order by phone, typed in');
  $sent = !empty($_POST['tell']) && order_mail($c, $o, 'We confirmed your order', 'Thank you for your call. This is what we wrote down. Is something not right? Call us.');
  go("/admin/order?ref=$o[ref]&ok=" . ($sent ? 'placedtold' : 'placed'));
}

/* changes the parts of an order that has no invoice yet. Returns an error text or goes back to the order. */
function lines_key($o) { return substr(hash('sha256', $o['lines']), 0, 16); }
function changeable($o) { return $o['status'] !== 'cancelled' && !invoice('oid', $o['id']); }
function change_order($o) {
  if (!changeable($o)) return 'Not changed. This order has an invoice or is cancelled.';
  if (!hash_equals(lines_key($o), (string) ($_POST['key'] ?? ''))) return 'Not changed. Someone else changed this order in the meantime. Look at it again.';
  $c = one('SELECT * FROM customers WHERE id=?', [$o['cid']]); $d = discounts($c); $l = json_decode($o['lines'], true) ?: []; $cost = json_decode($o['costs'], true) ?: []; $new = []; $nc = []; $log = [];
  foreach ($l as $k => $x) {
    $q = is_string($_POST['q'][$k] ?? null) ? trim($_POST['q'][$k]) : (string) $x['q']; if (!ctype_digit($q) || $q > 999) return "Not changed. Check the quantity of $x[n]."; $q = (int) $q;
    if ($q === 0) { $log[] = "$x[n] removed"; continue; } if ($q !== $x['q']) $log[] = "$x[n] from $x[q] to $q"; $x['q'] = $q; $z = $cost[$k] ?? null;
    if (can('cost') && $x['p'] !== null && is_string($_POST['pr'][$k] ?? null)) { $p = cents($_POST['pr'][$k]); if ($p === null) return "Not changed. Check the price of $x[n]."; if ($p !== $x['p']) { $log[] = "$x[n] price from " . money($x['p']) . ' to ' . money($p); $x['p'] = $p; if ($z) $z[3] = 1; } }
    $new[] = $x; $nc[] = $z;
  }
  $add = typed_parts(field('add', 4000, true), $d); if (is_string($add)) return "Not changed. $add"; $zc = line_costs($add, $d);
  foreach ($add as $k => $x) { $log[] = "$x[q] x $x[n] added"; foreach ($new as $j => $y) if ($y['b'] === $x['b'] && $y['n'] === $x['n']) { $new[$j]['q'] = min(999, $y['q'] + $x['q']); continue 2; } $new[] = $x; $nc[] = $zc[$k]; }
  if (!$new) return 'Not changed. An order needs at least one part. Choose the status Cancelled if nothing is left.'; if (!$log) go("/admin/order?ref=$o[ref]");
  $o['lines'] = json_encode($new); $o['costs'] = json_encode($nc); $o['open'] = lines_open($new); $o['total'] = lines_sum($new) + (int) $o['fee'];
  q('UPDATE orders SET lines=?,costs=?,open=?,total=? WHERE id=?', [$o['lines'], $o['costs'], $o['open'], $o['total'], $o['id']]); note($o['id'], 'Parts changed: ' . implode(', ', $log)); if ($o['status'] === 'done') make_invoice($o);
  $sent = !empty($_POST['tell']) && order_mail($c, $o, 'We changed your order', 'We changed the parts in your order. This is the order now. Is something not right? Call us.'); go("/admin/order?ref=$o[ref]&ok=" . ($sent ? 'changedtold' : 'changed'));
}
