<?php
if (!defined('JP')) exit;
/* An order that is completed gets one invoice. The numbers and amounts stay as they were on that day.
   The PDF files are in jpautoparts-data/invoices, outside the website folder. */
/* GST/HST by province, rates of the Canada Revenue Agency, December 2026. Provincial taxes such as PST and QST are not in here. */
const PROVINCES = ['ON' => ['Ontario', 'HST', 13], 'NB' => ['New Brunswick', 'HST', 15], 'NL' => ['Newfoundland and Labrador', 'HST', 15], 'NS' => ['Nova Scotia', 'HST', 14], 'PE' => ['Prince Edward Island', 'HST', 15],
  'AB' => ['Alberta', 'GST', 5], 'BC' => ['British Columbia', 'GST', 5], 'MB' => ['Manitoba', 'GST', 5], 'NT' => ['Northwest Territories', 'GST', 5], 'NU' => ['Nunavut', 'GST', 5], 'QC' => ['Quebec', 'GST', 5], 'SK' => ['Saskatchewan', 'GST', 5], 'YT' => ['Yukon', 'GST', 5]];
/* the tax follows the place where the customer gets the goods: Ontario when they pick up at the shop */
function tax_province($o, $c) { $p = ($o['prov'] ?? '') ?: $c['prov']; return !delivered($o) || !isset(PROVINCES[$p]) ? 'ON' : $p; }
/* 9 digits with a check digit, then RT and 4 digits */
function tax_number($s) {
  if (!preg_match('/^(\d{9})RT(\d{4})$/', preg_replace('/[\s-]/', '', strtoupper($s)), $m) || (int) $m[1] === 0) return null;
  $t = 0; foreach (str_split($m[1]) as $k => $d) { $d = $k % 2 ? $d * 2 : (int) $d; $t += $d > 9 ? $d - 9 : $d; } return $t % 10 ? null : "$m[1] RT$m[2]";
}
function invoice_tables($db) {
  if ($db->query('PRAGMA user_version')->fetchColumn() >= 4) return;
  $db->exec('BEGIN IMMEDIATE');
  try {
    if ($db->query('PRAGMA user_version')->fetchColumn() < 3) $db->exec("ALTER TABLE customers ADD COLUMN address TEXT DEFAULT '';
      CREATE TABLE invoices(id INTEGER PRIMARY KEY, no TEXT UNIQUE, year INT, seq INT, oid INT UNIQUE, cid INT, at INT, sub INT, taxed INT, total INT, data TEXT, UNIQUE(year,seq)); PRAGMA user_version=3;");
    if ($db->query('PRAGMA user_version')->fetchColumn() < 4) $db->exec("ALTER TABLE customers ADD COLUMN prov TEXT DEFAULT 'ON'; PRAGMA user_version=4;");
    $db->exec('COMMIT');
  } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
/* the terms are examples until they are saved on /admin/invoices */
function invoice_settings() { return (json_decode(setting('invoice'), true) ?: []) + ['name' => 'JP Auto Parts', 'address' => "4471 Chesswood Drive\nToronto, ON M3J 2C3", 'hst' => '', 'days' => 30, 'pay' => '']; }
function invoice($by, $v) { $i = one("SELECT * FROM invoices WHERE $by=?", [$v]); if ($i) $i['data'] = json_decode($i['data'], true); return $i; }

/* everything that is on the invoice of this order: [data, subtotal, tax], or null when a price is still missing */
function invoice_data($o) {
  $l = json_decode($o['lines'], true) ?: []; if (!$l || $o['open'] || $o['fee'] === null) return null; foreach ($l as $x) if ($x['p'] === null) return null;
  $c = one('SELECT * FROM customers WHERE id=?', [$o['cid']]); $s = invoice_settings(); [$prov, $tn, $rate] = PROVINCES[tax_province($o, $c)]; $sub = array_sum(array_map(fn($x) => $x['p'] * $x['q'], $l)) + $o['fee']; $tax = (int) round($sub * $rate / 100);
  return [['seller' => ['name' => $s['name'], 'address' => $s['address'], 'hst' => $s['hst']], 'tax' => $tn, 'rate' => (float) $rate, 'prov' => $prov, 'days' => (int) $s['days'], 'pay' => $s['pay'], 'buyer' => ['business' => $c['business'], 'name' => $c['name'], 'address' => $c['address'], 'email' => $c['email'], 'phone' => $c['phone']], 'ref' => $o['ref'], 'po' => $o['po'], 'car' => $o['car'], 'delivery' => $o['delivery'], 'ship' => $o['ship'], 'fee' => (int) $o['fee'], 'lines' => $l], $sub, $tax];
}
function make_invoice($o) {
  if ($i = invoice('oid', $o['id'])) return $i;
  if (!$x = invoice_data($o)) return null; [$d, $sub, $tax] = $x; $y = (int) date('Y'); $at = time();
  acc()->exec('BEGIN IMMEDIATE');
  try {
    if (!one('SELECT id FROM invoices WHERE oid=?', [$o['id']])) { $n = (int) one('SELECT MAX(seq) n FROM invoices WHERE year=?', [$y])['n'] + 1; q('INSERT INTO invoices(no,year,seq,oid,cid,at,sub,taxed,total,data) VALUES(?,?,?,?,?,?,?,?,?,?)', [sprintf('INV-%d-%04d', $y, $n), $y, $n, $o['id'], $o['cid'], $at, $sub, $tax, $sub + $tax, json_encode($d)]); }
    acc()->exec('COMMIT');
  } catch (Throwable $e) { acc()->exec('ROLLBACK'); throw $e; }
  $i = invoice('oid', $o['id']); if ($i['at'] === $at) note($o['id'], "Invoice $i[no] made", is_admin() ? null : 'Website'); return $i;
}
/* the PDF, from the file or made again. An invoice without a tax number gets the number as soon as it is filled in. */
function invoice_pdf($i) {
  $dir = data_dir() . '/invoices'; $f = "$dir/$i[no].pdf"; $s = invoice_settings();
  if ($i['data']['seller']['hst'] === '' && $s['hst'] !== '') { $i['data']['seller'] = ['name' => $s['name'], 'address' => $s['address'], 'hst' => $s['hst']]; q('UPDATE ' . (($i['data']['kind'] ?? '') === 'credit' ? 'credits' : 'invoices') . ' SET data=? WHERE id=?', [json_encode($i['data']), $i['id']]); @unlink($f); }
  if ($i['data']['seller']['hst'] !== '' && is_file($f) && filesize($f) > 500) return file_get_contents($f);
  $pdf = draw_invoice($i); if (!is_dir($dir)) @mkdir($dir, 0750); if (@file_put_contents("$f.tmp", $pdf, LOCK_EX)) { @chmod("$f.tmp", 0600); @rename("$f.tmp", $f); } return $pdf;
}
/* completed orders from before the invoices, or without one for another reason, get it now */
function missing_invoices($cid = 0) { foreach (q("SELECT o.* FROM orders o LEFT JOIN invoices i ON i.oid=o.id WHERE o.status='done' AND o.open=0 AND o.fee IS NOT NULL AND i.id IS NULL" . ($cid ? ' AND o.cid=' . (int) $cid : '') . ' ORDER BY o.at LIMIT 200')->fetchAll() as $o) make_invoice($o); }
/* [text, address] of the download for an order, or null. Before the order is completed it is a pro forma invoice without a number. */
function invoice_link($o, $base) {
  if ($i = invoice('oid', $o['id'])) return ["Download invoice $i[no]", "$base/invoice?no=$i[no]&save=1"];
  return $o['status'] === 'cancelled' || $o['open'] || $o['fee'] === null ? null : ['Download pro forma invoice', "$base/invoice?ref=$o[ref]&save=1"];
}
/* $cid: the customer who asks, or null for an admin */
function show_invoice($cid = null) {
  $mine = fn($x) => $x && ($cid === null || (int) $x['cid'] === (int) $cid) ? $x : null; $i = $mine(invoice('no', str('no')) ?? credit('no', str('no'))); $p = '';
  if (!$i && $o = $mine(one('SELECT * FROM orders WHERE ref=?', [str('ref')]))) {
    $i = $o['status'] === 'done' ? make_invoice($o) : invoice('oid', $o['id']);
    if (!$i && $o['status'] !== 'cancelled' && $x = invoice_data($o)) { $p = draw_invoice(['no' => '', 'at' => $o['at'], 'sub' => $x[1], 'taxed' => $x[2], 'total' => $x[1] + $x[2], 'data' => $x[0]]); $name = "pro-forma-$o[ref]"; }
  }
  if ($i) { $p = invoice_pdf($i); $name = $i['no']; }
  if ($p === '') { http_response_code(404); exit('This invoice does not exist.'); }
  header('Content-Type: application/pdf'); header('Content-Disposition: ' . (str('save') ? 'attachment' : 'inline') . "; filename=\"JP-Auto-Parts-$name.pdf\""); header('Content-Length: ' . strlen($p)); exit($p);
}
/* parts that had no price at the moment of the order: the sales desk fills it in on the order page */
function price_open_lines($o) {
  $l = json_decode($o['lines'], true) ?: []; $did = false;
  foreach ($l as $k => $x) if ($x['p'] === null) {
    $v = trim((string) (is_string($_POST['price'][$k] ?? null) ? $_POST['price'][$k] : '')); if ($v === '') continue;
    $c = cents($v); if ($c === null) return "Not saved. Check the price of $x[n]."; $l[$k]['p'] = $l[$k]['l'] = $c; $did = true;
    $n = is_string($_POST['what'][$k] ?? null) ? trim(mb_substr(preg_replace('/\p{C}+/u', ' ', $_POST['what'][$k]), 0, 120)) : ''; if ($n !== '') $l[$k]['d'] = $n;
  }
  if (isset($_POST['fee']) && delivered($o) && !invoice('oid', $o['id'])) {
    $v = field('fee', 12); $c = $v === '' ? null : cents($v); if ($v !== '' && $c === null) return 'Not saved. Check the delivery costs.'; if ($c !== $o['fee']) { $o['fee'] = $c; $did = true; }
  }
  if (!$did) return $o;
  $o['lines'] = json_encode($l); $o['open'] = count(array_filter($l, fn($x) => $x['p'] === null)); $o['total'] = array_sum(array_map(fn($x) => $x['p'] * $x['q'], $l)) + (int) $o['fee'];
  q('UPDATE orders SET lines=?,open=?,total=?,fee=? WHERE id=?', [$o['lines'], $o['open'], $o['total'], $o['fee'], $o['id']]); return $o;
}
/* mail the status of an order, with the invoice when it is completed */
function tell_customer($o) {
  $i = $o['status'] === 'done' ? make_invoice($o) : null; [$s, $m] = status_mail($o, $i);
  return send_mail($o['email'], $s, $m, EMAIL, $i ? [[invoice_pdf($i), 'application/pdf', "JP-Auto-Parts-$i[no].pdf"]] : []);
}
function handle_invoice($path) {
  /* the same email as the customer gets, but to the admin who is logged in */
  if ($path === 'admin/invoice' && ($_POST['do'] ?? '') === 'test') {
    $i = invoice('no', field('no', 20)); $o = $i ? one('SELECT o.*, c.email, c.name FROM orders o JOIN customers c ON c.id=o.cid WHERE o.id=?', [$i['oid']]) : null; if (!$o) go('/admin/invoices');
    [$s, $m] = status_mail(['status' => 'done'] + $o, $i); go("/admin/order?ref=$o[ref]&ok=" . (send_mail(me()['email'], "Test: $s", $m, EMAIL, [[invoice_pdf($i), 'application/pdf', "JP-Auto-Parts-$i[no].pdf"]]) ? 'test' : 'notest') . '#invoice');
  }
  if ($path === 'admin/invoice' && in_array($_POST['do'] ?? '', ['paid', 'unpaid', 'credit'], true)) {
    $o = one('SELECT o.*, c.email, c.name FROM orders o JOIN customers c ON c.id=o.cid WHERE ref=?', [field('ref', 30)]); $i = $o ? invoice('oid', $o['id']) : null; if (!$i) go('/admin/invoices');
    return handle_payment($o, $i, $_POST['do']);
  }
  if ($path === 'admin/invoice') {
    $o = one("SELECT o.*, c.email, c.name FROM orders o JOIN customers c ON c.id=o.cid WHERE ref=? AND o.status='done'", [field('ref', 30)]); if (!$o) go('/admin/invoices');
    if ($o['open'] || $o['fee'] === null) go("/admin/order?ref=$o[ref]"); go("/admin/order?ref=$o[ref]&ok=" . (tell_customer($o) ? 'invoiced' : 'uninvoiced'));
  }
  if ($path === 'admin/invoices') {
    $n = field('hst', 30); $days = field('days', 3); $v = ['name' => field('name', 80), 'address' => field('address', 200, true), 'hst' => $n === '' ? '' : tax_number($n), 'days' => (int) $days, 'pay' => field('pay', 400, true)];
    if ($v['name'] === '' || $v['address'] === '') return 'Not saved. Fill in the name and address of your business.';
    if ($v['hst'] === null) return 'Not saved. This HST number is not valid. It has 9 digits, then RT and 4 digits.';
    if (!ctype_digit($days)) return 'Not saved. Fill in the number of days to pay, or 0.';
    setting('invoice', json_encode($v)); go('/admin/invoices?ok=saved');
  }
  return null;
}

function draw_invoice($i) {
  require_once __DIR__ . '/fpdf/fpdf.php';
  $d = $i['data']; $pro = $i['no'] === ''; $cn = ($d['kind'] ?? '') === 'credit'; $what = $cn ? 'Credit note' : ($pro ? 'Pro forma invoice' : 'Invoice'); $w = fn($s) => (string) @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $s); $L = 18; $R = 197.9; $W = $R - $L;
  $p = new class('P', 'mm', 'Letter') extends FPDF {
    public $foot = '';
    function Footer() { $this->SetY(-17); $this->SetDrawColor(220, 223, 225); $this->Line(18, $this->GetY(), 197.9, $this->GetY()); $this->SetFont('Helvetica', '', 8.5); $this->SetTextColor(93, 89, 86); $this->Cell(140, 9, $this->foot); $this->Cell(0, 9, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R'); }
    function lines($w, $s) { $n = 0; foreach (explode("\n", $s) as $r) { $x = 0; $n++; foreach (explode(' ', $r) as $t) { $c = $this->GetStringWidth("$t "); if ($x > 0 && $x + $c > $w - 2) { $n++; $x = 0; } $x += $c; } } return $n; }
  };
  $ink = fn() => $p->SetTextColor(26, 24, 23); $soft = fn() => $p->SetTextColor(93, 89, 86); $font = fn($s, $b = '') => $p->SetFont('Helvetica', $b, $s);
  $p->foot = $w($d['seller']['name'] . ', ' . str_replace("\n", ', ', $d['seller']['address']) . ', ' . PHONE . ', ' . EMAIL);
  $p->AliasNbPages(); $p->SetTitle($w("$what " . ($pro ? $d['ref'] : $i['no']))); $p->SetAuthor($w($d['seller']['name'])); $p->SetMargins($L, 16, 18); $p->SetAutoPageBreak(false); $p->AddPage();
  $p->SetFillColor(196, 22, 28); $p->Rect(0, 0, 216, 2.2, 'F'); $p->Image(dirname(__DIR__) . '/assets/logo-mail.png', $L, 14, 58);
  $ink(); $font($pro ? 23 : 27, 'B'); $p->SetXY(110, 15); $p->Cell($R - 110, 11, $what, 0, 2, 'R'); $font(11.5); $p->Cell($R - 110, 6, $pro ? $d['ref'] : $i['no'], 0, 0, 'R');
  $y = 45; if ($pro || $d['seller']['hst'] === '') { $p->SetFillColor(246, 226, 184); $p->Rect($L, 37, $W, 8, 'F'); $font(9.5, 'B'); $p->SetXY($L + 3, 37); $p->Cell($W, 8, $w($pro ? 'This is not the invoice yet. You receive that when the order is completed.' : 'Example, not a valid tax ' . ($cn ? 'credit note' : 'invoice') . '. The GST/HST number of the seller is not filled in yet.')); $y = 53; }
  $col = function ($x, $wd, $head, $rows) use ($p, $w, $ink, $soft, $font, $y) { $p->SetXY($x, $y); $soft(); $font(9.5); $p->Cell($wd, 5.5, $head, 0, 2); $ink(); foreach ($rows as $k => $r) if (trim((string) $r) !== '') { $font(10.5, $k === 0 ? 'B' : ''); $p->SetX($x); $p->MultiCell($wd, 5.2, $w($r), 0, 'L'); } return $p->GetY(); };
  $b = $d['buyer']; $s = $d['seller'];
  $y1 = $col($L, 58, $cn ? 'Credit to' : 'Invoice to', [$b['business'], $b['name'], $b['address'], $b['phone'], $b['email']]);
  $y2 = $col(80, 54, 'From', [$s['name'], $s['address'], 'GST/HST number', $s['hst'] !== '' ? $s['hst'] : '000000000 RT0001 (example)']);
  $p->SetXY(139, $y); $fy = $y; foreach ([$pro ? 'Order date' : ($cn ? 'Date' : 'Invoice date') => date('F j, Y', $i['at']), 'For invoice' => $d['inv'] ?? '', 'Pay before' => $pro || $cn ? '' : ($d['days'] ? date('F j, Y', $i['at'] + $d['days'] * 86400) : 'On receipt'), 'Order' => $d['ref'], 'Your number' => $d['po'], 'Delivered in' => $d['prov'] ?? '', 'Vehicle' => $d['car']] as $k => $v) if (trim((string) $v) !== '') { $p->SetXY(139, $fy); $soft(); $font(9.5); $p->Cell(23, 5.8, $k); $ink(); $font(10); $p->MultiCell($R - 162, 5.8, $w($v), 0, 'R'); $fy = $p->GetY(); }
  $head = function ($y) use ($p, $L, $R, $ink, $font) { $ink(); $font(10, 'B'); $p->SetXY($L, $y); $p->Cell(104, 8, 'Part'); $p->Cell(18, 8, 'Quantity', 0, 0, 'R'); $p->Cell(28, 8, 'Price', 0, 0, 'R'); $p->Cell($R - $L - 150, 8, 'Amount', 0, 0, 'R'); $p->SetDrawColor(26, 24, 23); $p->SetLineWidth(.3); $p->Line($L, $y + 8, $R, $y + 8); $p->SetLineWidth(.2); return $y + 8; };
  $y = max($y1, $y2, $fy); if (!empty($d['ship']) && !$cn) { $p->SetXY($L, $y + 4); $soft(); $font(9.5); $p->Cell(29, 5.5, 'Delivery address'); $ink(); $font(10.5); $p->Cell($W - 29, 5.5, $w(str_replace("\n", ', ', $d['ship']))); $y += 7; }
  $y = $head($y + 10);
  foreach ($d['lines'] as $x) {
    $font(10.5); $t = $w($x['d']); $n = $p->lines(100, $t); $h = 5.2 * $n + 5 + 5.4; if ($y + $h > 255) { $p->AddPage(); $y = $head(16); }
    $ink(); $font(10.5); $p->SetXY($L, $y + 2.6); $p->MultiCell(102, 5.2, $t, 0, 'L'); $y3 = $p->GetY(); $soft(); $font(9); $p->SetX($L); $p->Cell(102, 5, $w(trim("$x[b] $x[n]") . ($x['l'] && $x['p'] < $x['l'] ? ', list price ' . money($x['l']) : '')));
    $ink(); $font(10.5); $p->SetXY($L + 104, $y + 2.6); $p->Cell(18, 5.2, $x['q'], 0, 0, 'R'); $p->Cell(28, 5.2, money($x['p']), 0, 0, 'R'); $p->Cell($R - $L - 150, 5.2, money($x['p'] * $x['q']), 0, 0, 'R');
    $y = max($y3 + 5, $y + 10) + 2.6; $p->SetDrawColor(220, 223, 225); $p->Line($L, $y, $R, $y);
  }
  $rows = bill_rows($i); $last = array_key_last($rows); $sum = array_pop($rows);
  if ($y > 212 - 6.5 * count($rows) - 5.4 * substr_count($d['pay'], "\n")) { $p->AddPage(); $y = 16; }
  $y += 4; foreach ($rows as $k => $v) { $p->SetXY(128, $y); $ink(); $font(10.5); $p->Cell(35, 6.5, $w($k)); $p->Cell($R - 163, 6.5, $v, 0, 0, 'R'); $y += 6.5; }
  $p->SetDrawColor(26, 24, 23); $p->SetLineWidth(.3); $p->Line(128, $y + 1.5, $R, $y + 1.5); $p->SetXY(128, $y + 3); $font(13, 'B'); $p->Cell(35, 8, $last); $p->Cell($R - 163, 8, "$sum CAD", 0, 0, 'R'); $y += 20;
  $p->SetXY($L, $y); $ink(); $font(10.5, 'B'); $p->Cell($W, 6, $cn ? 'About this credit note' : 'Payment', 0, 2); $font(10.5); $p->MultiCell(120, 5.4, $w($cn ? "Reason: $d[why]\n" . ($d['was_paid'] ? "You already paid invoice $d[inv], so we pay this amount back." : "Take this amount off invoice $d[inv] when you pay.") . "\nQuestions? Call " . PHONE . '.' : ($pro ? 'You do not have to pay yet. The invoice with the number and the payment date follows when the order is completed. Questions? Call ' . PHONE . '.' : ($d['days'] ? "Pay within $d[days] days, before " . date('F j, Y', $i['at'] + $d['days'] * 86400) . '.' : 'Pay on receipt.') . " Mention $i[no] with your payment." . ($d['pay'] !== '' ? "\n$d[pay]\nQuestions about this invoice? Call " . PHONE . '.' : "\nCall " . PHONE . ' for the payment details or with questions about this invoice.'))), 0, 'L');
  return $p->Output('S');
}
