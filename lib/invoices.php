<?php
if (!defined('JP')) exit;
/* An order that is completed gets one invoice. The numbers and amounts stay as they were on that day.
   The PDF files are in jpautoparts-data/invoices, outside the website folder. */
function invoice_tables($db) {
  if ($db->query('PRAGMA user_version')->fetchColumn() >= 3) return;
  $db->exec('BEGIN IMMEDIATE');
  try {
    if ($db->query('PRAGMA user_version')->fetchColumn() < 3) $db->exec("ALTER TABLE customers ADD COLUMN address TEXT DEFAULT '';
      CREATE TABLE invoices(id INTEGER PRIMARY KEY, no TEXT UNIQUE, year INT, seq INT, oid INT UNIQUE, cid INT, at INT, sub INT, taxed INT, total INT, data TEXT, UNIQUE(year,seq)); PRAGMA user_version=3;");
    $db->exec('COMMIT');
  } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
/* tax and terms are examples until they are saved on /admin/invoices */
function invoice_settings() { return (json_decode(setting('invoice'), true) ?: []) + ['name' => 'JP Auto Parts', 'address' => "4471 Chesswood Drive\nToronto, ON M3J 2C3", 'hst' => '', 'tax' => 'HST', 'rate' => 13, 'days' => 30, 'pay' => '']; }
function invoice($by, $v) { $i = one("SELECT * FROM invoices WHERE $by=?", [$v]); if ($i) $i['data'] = json_decode($i['data'], true); return $i; }

function make_invoice($o) {
  if ($i = invoice('oid', $o['id'])) return $i;
  $l = json_decode($o['lines'], true) ?: []; if (!$l || $o['open']) return null; foreach ($l as $x) if ($x['p'] === null) return null;
  $c = one('SELECT * FROM customers WHERE id=?', [$o['cid']]); $s = invoice_settings(); $sub = array_sum(array_map(fn($x) => $x['p'] * $x['q'], $l)); $tax = (int) round($sub * $s['rate'] / 100); $y = (int) date('Y'); $at = time();
  $d = ['seller' => ['name' => $s['name'], 'address' => $s['address'], 'hst' => $s['hst']], 'tax' => $s['tax'], 'rate' => (float) $s['rate'], 'days' => (int) $s['days'], 'pay' => $s['pay'], 'buyer' => ['business' => $c['business'], 'name' => $c['name'], 'address' => $c['address'], 'email' => $c['email'], 'phone' => $c['phone']], 'ref' => $o['ref'], 'po' => $o['po'], 'car' => $o['car'], 'delivery' => $o['delivery'], 'lines' => $l];
  acc()->exec('BEGIN IMMEDIATE');
  try {
    if (!one('SELECT id FROM invoices WHERE oid=?', [$o['id']])) { $n = (int) one('SELECT MAX(seq) n FROM invoices WHERE year=?', [$y])['n'] + 1; q('INSERT INTO invoices(no,year,seq,oid,cid,at,sub,taxed,total,data) VALUES(?,?,?,?,?,?,?,?,?,?)', [sprintf('INV-%d-%04d', $y, $n), $y, $n, $o['id'], $o['cid'], $at, $sub, $tax, $sub + $tax, json_encode($d)]); }
    acc()->exec('COMMIT');
  } catch (Throwable $e) { acc()->exec('ROLLBACK'); throw $e; }
  return invoice('oid', $o['id']);
}
/* the PDF, from the file or made again. An invoice without a tax number gets the number as soon as it is filled in. */
function invoice_pdf($i) {
  $dir = data_dir() . '/invoices'; $f = "$dir/$i[no].pdf"; $s = invoice_settings();
  if ($i['data']['seller']['hst'] === '' && $s['hst'] !== '') { $i['data']['seller'] = ['name' => $s['name'], 'address' => $s['address'], 'hst' => $s['hst']]; q('UPDATE invoices SET data=? WHERE id=?', [json_encode($i['data']), $i['id']]); @unlink($f); }
  if (is_file($f) && filesize($f) > 500) return file_get_contents($f);
  $pdf = draw_invoice($i); if (!is_dir($dir)) @mkdir($dir, 0750); if (@file_put_contents("$f.tmp", $pdf, LOCK_EX)) { @chmod("$f.tmp", 0600); @rename("$f.tmp", $f); } return $pdf;
}
function show_invoice($i) {
  if (!$i) { http_response_code(404); exit('This invoice does not exist.'); }
  $p = invoice_pdf($i); header('Content-Type: application/pdf'); header('Content-Disposition: ' . (str('save') ? 'attachment' : 'inline') . "; filename=\"JP-Auto-Parts-$i[no].pdf\""); header('Content-Length: ' . strlen($p)); exit($p);
}
/* parts that had no price at the moment of the order: the sales desk fills it in on the order page */
function price_open_lines($o) {
  $l = json_decode($o['lines'], true) ?: []; $did = false;
  foreach ($l as $k => $x) if ($x['p'] === null) {
    $v = trim((string) (is_string($_POST['price'][$k] ?? null) ? $_POST['price'][$k] : '')); if ($v === '') continue;
    $c = cents($v); if ($c === null) return "Not saved. Check the price of $x[n]."; $l[$k]['p'] = $l[$k]['l'] = $c; $did = true;
    $n = is_string($_POST['what'][$k] ?? null) ? trim(mb_substr(preg_replace('/\p{C}+/u', ' ', $_POST['what'][$k]), 0, 120)) : ''; if ($n !== '') $l[$k]['d'] = $n;
  }
  if (!$did) return $o;
  $o['lines'] = json_encode($l); $o['open'] = count(array_filter($l, fn($x) => $x['p'] === null)); $o['total'] = array_sum(array_map(fn($x) => $x['p'] * $x['q'], $l));
  q('UPDATE orders SET lines=?,open=?,total=? WHERE id=?', [$o['lines'], $o['open'], $o['total'], $o['id']]); return $o;
}
/* mail the status of an order, with the invoice when it is completed */
function tell_customer($o) {
  $i = $o['status'] === 'done' ? make_invoice($o) : null; [$s, $m] = status_mail($o, $i);
  return send_mail($o['email'], $s, $m, EMAIL, $i ? [[invoice_pdf($i), 'application/pdf', "JP-Auto-Parts-$i[no].pdf"]] : []);
}
function handle_invoice($path) {
  if ($path === 'admin/invoice') {
    $o = one("SELECT o.*, c.email, c.name FROM orders o JOIN customers c ON c.id=o.cid WHERE ref=? AND o.status='done'", [field('ref', 30)]); if (!$o) go('/admin/invoices');
    if ($o['open']) go("/admin/order?ref=$o[ref]"); go("/admin/order?ref=$o[ref]&ok=" . (tell_customer($o) ? 'invoiced' : 'uninvoiced'));
  }
  if ($path === 'admin/invoices') {
    $r = percent($_POST['rate'] ?? '', 30); $days = field('days', 3); $v = ['name' => field('name', 80), 'address' => field('address', 200, true), 'hst' => field('hst', 30), 'tax' => field('tax', 20), 'rate' => $r, 'days' => (int) $days, 'pay' => field('pay', 400, true)];
    if ($v['name'] === '' || $v['address'] === '') return 'Not saved. Fill in the name and address of your business.';
    if ($r === false || $r === null || $v['tax'] === '') return 'Not saved. Fill in the name of the tax and a percentage.';
    if (!ctype_digit($days)) return 'Not saved. Fill in the number of days to pay, or 0.';
    setting('invoice', json_encode($v)); go('/admin/invoices?ok=saved');
  }
  return null;
}

function draw_invoice($i) {
  require_once __DIR__ . '/fpdf/fpdf.php';
  $d = $i['data']; $w = fn($s) => (string) @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $s); $L = 18; $R = 197.9; $W = $R - $L;
  $p = new class('P', 'mm', 'Letter') extends FPDF {
    public $foot = '';
    function Footer() { $this->SetY(-17); $this->SetDrawColor(220, 223, 225); $this->Line(18, $this->GetY(), 197.9, $this->GetY()); $this->SetFont('Helvetica', '', 8.5); $this->SetTextColor(93, 89, 86); $this->Cell(140, 9, $this->foot); $this->Cell(0, 9, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'R'); }
    function lines($w, $s) { $n = 0; foreach (explode("\n", $s) as $r) { $x = 0; $n++; foreach (explode(' ', $r) as $t) { $c = $this->GetStringWidth("$t "); if ($x > 0 && $x + $c > $w - 2) { $n++; $x = 0; } $x += $c; } } return $n; }
  };
  $ink = fn() => $p->SetTextColor(26, 24, 23); $soft = fn() => $p->SetTextColor(93, 89, 86); $font = fn($s, $b = '') => $p->SetFont('Helvetica', $b, $s);
  $p->foot = $w($d['seller']['name'] . ', ' . str_replace("\n", ', ', $d['seller']['address']) . ', ' . PHONE . ', ' . EMAIL);
  $p->AliasNbPages(); $p->SetTitle($w("Invoice $i[no]")); $p->SetAuthor($w($d['seller']['name'])); $p->SetMargins($L, 16, 18); $p->SetAutoPageBreak(false); $p->AddPage();
  $p->SetFillColor(196, 22, 28); $p->Rect(0, 0, 216, 2.2, 'F'); $p->Image(dirname(__DIR__) . '/assets/logo-mail.png', $L, 14, 58);
  $ink(); $font(27, 'B'); $p->SetXY(110, 15); $p->Cell($R - 110, 11, 'Invoice', 0, 2, 'R'); $font(11.5); $p->Cell($R - 110, 6, $i['no'], 0, 0, 'R');
  $y = 45; if ($d['seller']['hst'] === '') { $p->SetFillColor(246, 226, 184); $p->Rect($L, 37, $W, 8, 'F'); $font(9.5, 'B'); $p->SetXY($L + 3, 37); $p->Cell($W, 8, $w("Example. The $d[tax] registration number of the seller is not filled in yet.")); $y = 53; }
  $col = function ($x, $wd, $head, $rows) use ($p, $w, $ink, $soft, $font, $y) { $p->SetXY($x, $y); $soft(); $font(9.5); $p->Cell($wd, 5.5, $head, 0, 2); $ink(); foreach ($rows as $k => $r) if (trim((string) $r) !== '') { $font(10.5, $k === 0 ? 'B' : ''); $p->SetX($x); $p->MultiCell($wd, 5.2, $w($r), 0, 'L'); } return $p->GetY(); };
  $b = $d['buyer']; $s = $d['seller'];
  $y1 = $col($L, 58, 'Invoice to', [$b['business'], $b['name'], $b['address'], $b['phone'], $b['email']]);
  $y2 = $col(80, 54, 'From', [$s['name'], $s['address'], $s['hst'] !== '' ? "$d[tax] number $s[hst]" : '']);
  $p->SetXY(139, $y); $fy = $y; foreach (['Invoice date' => date('F j, Y', $i['at']), 'Pay before' => $d['days'] ? date('F j, Y', $i['at'] + $d['days'] * 86400) : 'On receipt', 'Order' => $d['ref'], 'Your number' => $d['po'], 'Vehicle' => $d['car']] as $k => $v) if (trim((string) $v) !== '') { $p->SetXY(139, $fy); $soft(); $font(9.5); $p->Cell(23, 5.8, $k); $ink(); $font(10); $p->MultiCell($R - 162, 5.8, $w($v), 0, 'R'); $fy = $p->GetY(); }
  $head = function ($y) use ($p, $L, $R, $ink, $font) { $ink(); $font(10, 'B'); $p->SetXY($L, $y); $p->Cell(104, 8, 'Part'); $p->Cell(18, 8, 'Quantity', 0, 0, 'R'); $p->Cell(28, 8, 'Price', 0, 0, 'R'); $p->Cell($R - $L - 150, 8, 'Amount', 0, 0, 'R'); $p->SetDrawColor(26, 24, 23); $p->SetLineWidth(.3); $p->Line($L, $y + 8, $R, $y + 8); $p->SetLineWidth(.2); return $y + 8; };
  $y = $head(max($y1, $y2, $fy) + 10);
  foreach ($d['lines'] as $x) {
    $font(10.5); $t = $w($x['d']); $n = $p->lines(100, $t); $h = 5.2 * $n + 5 + 5.4; if ($y + $h > 255) { $p->AddPage(); $y = $head(16); }
    $ink(); $font(10.5); $p->SetXY($L, $y + 2.6); $p->MultiCell(102, 5.2, $t, 0, 'L'); $y3 = $p->GetY(); $soft(); $font(9); $p->SetX($L); $p->Cell(102, 5, $w(trim("$x[b] $x[n]") . ($x['l'] && $x['p'] < $x['l'] ? ', list price ' . money($x['l']) : '')));
    $ink(); $font(10.5); $p->SetXY($L + 104, $y + 2.6); $p->Cell(18, 5.2, $x['q'], 0, 0, 'R'); $p->Cell(28, 5.2, money($x['p']), 0, 0, 'R'); $p->Cell($R - $L - 150, 5.2, money($x['p'] * $x['q']), 0, 0, 'R');
    $y = max($y3 + 5, $y + 10) + 2.6; $p->SetDrawColor(220, 223, 225); $p->Line($L, $y, $R, $y);
  }
  if ($y > 199 - 5.4 * substr_count($d['pay'], "\n")) { $p->AddPage(); $y = 16; }
  $y += 4; foreach (['Subtotal' => $i['sub'], $d['tax'] . ' ' . pct($d['rate']) => $i['taxed']] as $k => $v) { $p->SetXY(128, $y); $ink(); $font(10.5); $p->Cell(35, 6.5, $w($k)); $p->Cell($R - 163, 6.5, money($v), 0, 0, 'R'); $y += 6.5; }
  $p->SetDrawColor(26, 24, 23); $p->SetLineWidth(.3); $p->Line(128, $y + 1.5, $R, $y + 1.5); $p->SetXY(128, $y + 3); $font(13, 'B'); $p->Cell(35, 8, 'Total'); $p->Cell($R - 163, 8, money($i['total']) . ' CAD', 0, 0, 'R'); $y += 20;
  $p->SetXY($L, $y); $ink(); $font(10.5, 'B'); $p->Cell($W, 6, 'Payment', 0, 2); $font(10.5); $p->MultiCell(120, 5.4, $w(($d['days'] ? "Pay within $d[days] days, before " . date('F j, Y', $i['at'] + $d['days'] * 86400) . '.' : 'Pay on receipt.') . " Mention $i[no] with your payment." . ($d['pay'] !== '' ? "\n$d[pay]" : '') . "\nQuestions about this invoice? Call " . PHONE . '.'), 0, 'L');
  return $p->Output('S');
}
