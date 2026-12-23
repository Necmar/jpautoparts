<?php
if (!defined('JP')) exit;
/* Payment of invoices, and credit notes for returns. An invoice never changes: a credit note takes an amount off it. */
const PAY_HOW = ['E-Transfer', 'Bank transfer', 'Cheque', 'Card', 'Cash'];
function credit($by, $v) { $i = one("SELECT * FROM credits WHERE $by=?", [$v]); if ($i) $i['data'] = json_decode($i['data'], true); return $i; }
function credits_of($i) { return array_map(fn($c) => ['data' => json_decode($c['data'], true)] + $c, q('SELECT * FROM credits WHERE iid=? ORDER BY id', [$i['id']])->fetchAll()); }
/* [state, open amount, credited amount, last day to pay or 0] */
function pay_state($i) {
  $c = (int) one('SELECT SUM(total) t FROM credits WHERE iid=?', [$i['id']])['t']; $d = is_array($i['data']) ? $i['data'] : json_decode($i['data'], true); $due = $d['days'] ? $i['at'] + $d['days'] * 86400 : 0; $open = $i['paid'] ? 0 : max(0, $i['total'] - $c);
  return [$c >= $i['total'] ? 'credited' : ($i['paid'] ? 'paid' : ($due && date('Ymd', $due) < date('Ymd') ? 'overdue' : 'open')), $open, $c, $due];
}
function pay_tag($s) { return '<span class="st ' . ['credited' => '', 'paid' => 'done', 'overdue' => 'late', 'open' => 'confirmed'][$s] . '">' . ['credited' => 'Credited', 'paid' => 'Paid', 'overdue' => 'Overdue', 'open' => 'Open'][$s] . '</span>'; }
/* what the customer reads about the payment */
function pay_text($i) { [$s, $open, , $due] = pay_state($i); return match ($s) { 'credited' => 'Credited, nothing to pay', 'paid' => 'Paid on ' . date('M j, Y', $i['paid']), 'overdue' => money($open) . ' was due on ' . date('M j, Y', $due), default => money($open) . ($due ? ' before ' . date('M j, Y', $due) : ', on receipt') }; }
/* how many of each line, and if the delivery, can still be credited */
function creditable($i) {
  $n = array_map(fn($x) => (int) $x['q'], $i['data']['lines']); $fee = (int) ($i['data']['fee'] ?? 0);
  foreach (credits_of($i) as $c) { foreach ($c['data']['lines'] as $x) $n[$x['k']] -= $x['q']; if ($c['data']['fee']) $fee = 0; } return [$n, $fee];
}
/* makes the credit note from the form. Returns the note, or an error text. */
function make_credit($i) {
  $keep = percent($_POST['keep'] ?? ''); if ($keep === false) return 'No credit note made. The part you keep is a number from 0 to 100.'; $why = field('why', 300);
  if ($why === '') return 'No credit note made. Fill in the reason.';
  acc()->exec('BEGIN IMMEDIATE');
  try {
    [$n, $fee] = creditable($i); $l = []; $sum = 0;
    foreach ($i['data']['lines'] as $k => $x) { $q = is_string($_POST['back'][$k] ?? null) ? trim($_POST['back'][$k]) : ''; if ($q === '' || $q === '0') continue;
      if (!ctype_digit($q) || (int) $q > $n[$k]) { acc()->exec('ROLLBACK'); return "No credit note made. You can credit $n[$k] of $x[n]."; } $l[] = ['q' => (int) $q, 'k' => $k] + $x; $sum += (int) $q * $x['p']; }
    if (empty($_POST['fee'])) $fee = 0; $held = (int) round($sum * ($keep ?? 0) / 100); $sub = $sum - $held + $fee; if ($sub <= 0) { acc()->exec('ROLLBACK'); return 'No credit note made. Fill in how many parts come back.'; }
    $was = one('SELECT SUM(sub) s, SUM(taxed) t FROM credits WHERE iid=?', [$i['id']]); $tax = $was['s'] + $sub >= $i['sub'] ? $i['taxed'] - (int) $was['t'] : (int) round($sub * $i['data']['rate'] / 100);
    $s = invoice_settings(); $d = ['kind' => 'credit', 'lines' => $l, 'fee' => $fee, 'keep' => $keep ?? 0, 'held' => $held, 'inv' => $i['no'], 'why' => $why, 'was_paid' => (bool) $i['paid'], 'seller' => ['name' => $s['name'], 'address' => $s['address'], 'hst' => $s['hst']]] + $i['data'];
    $y = (int) date('Y'); $no = (int) one('SELECT MAX(seq) n FROM credits WHERE year=?', [$y])['n'] + 1;
    q('INSERT INTO credits(no,year,seq,iid,cid,at,sub,taxed,total,data) VALUES(?,?,?,?,?,?,?,?,?,?)', [$name = sprintf('CN-%d-%04d', $y, $no), $y, $no, $i['id'], $i['cid'], time(), $sub, $tax, $sub + $tax, json_encode($d)]); acc()->exec('COMMIT');
  } catch (Throwable $e) { acc()->exec('ROLLBACK'); throw $e; }
  return credit('no', $name);
}
function tell_credit($o, $c) {
  $d = $c['data']; $t = 'You get a credit of ' . money($c['total']);
  $m = letter($t, [['p', 'Hello' . ($o['name'] ? " $o[name]" : '') . ','], ['p', "We made a credit note for invoice $d[inv]. " . ($d['was_paid'] ? 'You already paid this invoice, so we pay the amount back.' : 'You can take this amount off the invoice when you pay.') . ' The credit note is attached to this email as a PDF.'],
    ['facts', ['Credit note' => $c['no'], 'Invoice' => $d['inv'], 'Order' => $o['ref'], 'Reason' => $d['why']]], ['parts', $d['lines'], bill_rows($c)], ['button', 'View your order', base() . "/account/order?ref=$o[ref]"]]);
  return send_mail($o['email'], "Credit note $c[no] for invoice $d[inv]", $m, EMAIL, [[invoice_pdf($c), 'application/pdf', "JP-Auto-Parts-$c[no].pdf"]]);
}
/* the amounts under an invoice or credit note */
function bill_rows($i) {
  $d = $i['data']; $fee = (int) ($d['fee'] ?? 0); $held = (int) ($d['held'] ?? 0); $r = [];
  if ($fee || $held) $r['Parts'] = money($i['sub'] - $fee + $held); if ($held) $r['Handling ' . pct($d['keep'])] = '-' . money($held); if ($fee) $r['Delivery'] = money($fee);
  return $r + ['Subtotal' => money($i['sub']), "$d[tax] " . pct($d['rate']) => money($i['taxed']), (($d['kind'] ?? '') === 'credit' ? 'Total credit' : 'Total') => money($i['total'])];
}
/* the forms in the invoice box of an order */
function handle_payment($o, $i, $do) {
  $back = fn($ok) => go("/admin/order?ref=$o[ref]&ok=$ok#invoice");
  if ($do === 'paid') { $t = strtotime(field('on', 10) . ' 12:00') ?: 0; if (!$t || $t > time() + 86400 || $t < $i['at'] - 400 * 86400) return 'Not saved. Check the date of the payment.'; $h = field('how', 20); q('UPDATE invoices SET paid=?,how=? WHERE id=?', [$t, in_array($h, PAY_HOW, true) ? $h : '', $i['id']]); note($o['id'], "Invoice $i[no] paid" . (in_array($h, PAY_HOW, true) ? ", $h" : '')); $back('paid'); }
  if ($do === 'unpaid') { q("UPDATE invoices SET paid=0,how='' WHERE id=?", [$i['id']]); note($o['id'], "Invoice $i[no] set back to not paid"); $back('unpaid'); }
  if ($do === 'credit') { $c = make_credit($i); if (is_string($c)) return $c; note($o['id'], "Credit note $c[no], " . money($c['total']) . ", {$c['data']['why']}"); $back(!empty($_POST['tell']) && tell_credit($o, $c) ? 'credit' : 'creditonly'); }
  return null;
}
