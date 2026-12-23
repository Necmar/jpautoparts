<?php
if (!defined('JP')) exit;
/* Customer accounts: login, discounts per product group, orders. Stored outside the website folder. */
const STATUSES = ['new' => 'Received', 'confirmed' => 'Confirmed', 'ready' => 'Ready', 'done' => 'Completed', 'cancelled' => 'Cancelled'];
const SESSION_DAYS = 14;

function acc() {
  static $db = false; if ($db !== false) return $db;
  try {
    $dir = data_dir(); if (!is_dir($dir)) @mkdir($dir, 0750);
    $db = new PDO("sqlite:$dir/accounts.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]);
    $db->exec("CREATE TABLE IF NOT EXISTS customers(id INTEGER PRIMARY KEY, email TEXT UNIQUE COLLATE NOCASE, business TEXT, name TEXT, phone TEXT, role TEXT DEFAULT 'customer', status TEXT DEFAULT 'new', pass TEXT DEFAULT '', created INT, seen INT, note TEXT DEFAULT '');
      CREATE TABLE IF NOT EXISTS discounts(cid INT, cat TEXT, pct REAL, PRIMARY KEY(cid,cat));
      CREATE TABLE IF NOT EXISTS sessions(hash TEXT PRIMARY KEY, cid INT, csrf TEXT, expires INT);
      CREATE TABLE IF NOT EXISTS tokens(hash TEXT PRIMARY KEY, cid INT, expires INT);
      CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY, ref TEXT UNIQUE, cid INT, at INT, status TEXT DEFAULT 'new', po TEXT, delivery TEXT, car TEXT, note TEXT, total INT, open INT, lines TEXT);
      CREATE INDEX IF NOT EXISTS o ON orders(cid,at);");
    if (!$db->query('PRAGMA user_version')->fetchColumn()) $db->exec('ALTER TABLE sessions ADD COLUMN view INT DEFAULT 0; PRAGMA user_version=1;');
    @chmod("$dir/accounts.sqlite", 0600);
  } catch (Throwable $e) { error_log('JP accounts: ' . $e->getMessage()); $db = null; }
  return $db;
}
function q($sql, $a = []) { $s = acc()->prepare($sql); $s->execute($a); return $s; }
function one($sql, $a = []) { return acc() ? (q($sql, $a)->fetch() ?: null) : null; }

function cookie_name() { return str_starts_with(base(), 'https') ? '__Host-jp' : 'jp'; }
/* the person who is logged in, or null */
function me() {
  static $me = false; if ($me !== false) return $me;
  $c = $_COOKIE[cookie_name()] ?? ''; if (!is_string($c) || strlen($c) !== 64) return $me = null;
  $me = one("SELECT c.*, s.csrf, s.expires, s.view FROM sessions s JOIN customers c ON c.id=s.cid WHERE s.hash=? AND s.expires>? AND c.status='active'", [hash('sha256', $c), time()]);
  if ($me && $me['expires'] < time() + (SESSION_DAYS - 1) * 86400) {
    q('UPDATE sessions SET expires=? WHERE hash=?', [time() + SESSION_DAYS * 86400, hash('sha256', $c)]); q('UPDATE customers SET seen=? WHERE id=?', [time(), $me['id']]); set_session($c, time() + SESSION_DAYS * 86400);
  }
  return $me;
}
function set_session($v, $until) { setcookie(cookie_name(), $v, ['expires' => $until, 'path' => '/', 'secure' => str_starts_with(base(), 'https'), 'httponly' => true, 'samesite' => 'Lax']); }
function start_session($cid) {
  $v = bin2hex(random_bytes(32)); q('DELETE FROM sessions WHERE expires<?', [time()]);
  q('INSERT INTO sessions(hash,cid,csrf,expires) VALUES(?,?,?,?)', [hash('sha256', $v), $cid, bin2hex(random_bytes(16)), time() + SESSION_DAYS * 86400]); q('UPDATE customers SET seen=? WHERE id=?', [time(), $cid]);
  set_session($v, time() + SESSION_DAYS * 86400);
}
function is_admin() { return (me()['role'] ?? '') === 'admin'; }
function buyer() { $m = me(); return $m && $m['role'] === 'customer' ? $m : null; }

/* the customer whose prices an admin is looking at */
function viewing() { static $v = false; if ($v === false) $v = is_admin() && me()['view'] ? one("SELECT * FROM customers WHERE id=? AND role='customer'", [me()['view']]) : null; return $v; }

/* discounts */
function discounts($cid) { return array_map('floatval', array_column(q('SELECT cat,pct FROM discounts WHERE cid=? AND pct>0', [$cid])->fetchAll(), 'pct', 'cat')); }
function my_discounts() { static $d; return $d ??= ($c = buyer() ?? viewing()) ? discounts($c['id']) : []; }
function net($r) { return (int) round($r['price'] * (100 - (my_discounts()[$r['cat']] ?? 0)) / 100); }
function pct($n) { return rtrim(rtrim(number_format($n, 2), '0'), '.') . '%'; }
function price_tag($r) { $n = net($r); return '<span class="price">' . money($n) . ($n < $r['price'] ? '<small>List ' . money($r['price']) . '</small>' : '') . '</span>'; }
/* sort on the price this person pays */
function price_sql() { $s = ''; foreach (my_discounts() as $c => $p) if (isset(CATS[$c])) $s .= " WHEN '$c' THEN " . (100 - $p); return $s ? "price*(CASE cat$s ELSE 100 END)" : 'price'; }

/* posts from our own pages only */
function own_post() {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
  $o = $_SERVER['HTTP_ORIGIN'] ?? '';
  return $o !== '' ? parse_url($o, PHP_URL_HOST) === strtok(host(), ':') : !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['cross-site', 'same-site'], true);
}
function csrf_ok() { return me() && own_post() && hash_equals(me()['csrf'], (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '')); }
function csrf() { return '<input type="hidden" name="csrf" value="' . e(me()['csrf'] ?? '') . '">'; }
function go($to) { header('Location: ' . $to, true, 303); exit; }
function flash() { return ['saved' => 'Saved.', 'sent' => 'Saved. We sent the login link.', 'unsent' => 'Saved, but the login link could not be mailed.', 'status' => 'Status changed.', 'password' => 'Your password is saved.', 'prices' => 'The new price list is live.'][str('ok')] ?? ''; }

/* link to choose a password */
function login_link($c, $hours) {
  $t = bin2hex(random_bytes(24)); q('DELETE FROM tokens WHERE cid=? OR expires<?', [$c['id'], time()]);
  q('INSERT INTO tokens VALUES(?,?,?)', [hash('sha256', $t), $c['id'], time() + $hours * 3600]);
  return base() . '/password?t=' . $t;
}
function mail_link($c, $first) {
  $h = $first ? 168 : 2; $l = login_link($c, $h);
  if ($c['role'] === 'admin') @file_put_contents(data_dir() . '/admin-login-link.txt', "$l\nValid for $h hours. Do not share this link.\n");
  return send_mail($c['email'], $first ? 'Your business account at JP Auto Parts' : 'Choose a new password for JP Auto Parts',
    "Hello" . ($c['name'] ? " $c[name]" : '') . ",\n\n" . ($first ? "Your business account at JP Auto Parts is ready. You see your own prices on the website and you can place orders online.\n\nChoose your password with this link:\n" : "You asked for a new password. Choose it with this link:\n") . "$l\n\nThe link works for " . ($first ? '7 days' : '2 hours') . ' and only once.' . ($first ? '' : ' Did you not ask for this? Then you can ignore this email.') . "\n\nQuestions? Call " . PHONE . ".\n\nJP Auto Parts\n" . base() . "\n", EMAIL);
}

function handle_login() {
  $email = field('email', 120); $c = one('SELECT * FROM customers WHERE email=?', [$email]); $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  if (!own_post() || !acc()) return 'Logging in does not work right now. Call us at ' . PHONE . '.';
  if (!allowed("login $ip", 30, 3600) || !allowed('login ' . strtolower($email), 10, 900)) return 'Too many attempts. Wait 15 minutes, or choose a new password.';
  /* without an account we do the same amount of work, so the response time gives nothing away */
  $p = (string) ($_POST['password'] ?? ''); $good = $c && $c['pass'] !== '' ? password_verify($p, $c['pass']) : password_hash($p, PASSWORD_DEFAULT) === '';
  if (!$good || !$c || $c['pass'] === '' || $c['status'] !== 'active') return 'This email address and password do not match.';
  if (password_needs_rehash($c['pass'], PASSWORD_DEFAULT)) q('UPDATE customers SET pass=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $c['id']]);
  start_session($c['id']); $n = field('next', 200);
  go($c['role'] === 'admin' ? '/admin' : (preg_match('~^/(parts|part|request|account)\b[^\\\\]*$~', $n) ? $n : '/account'));
}
/* always the same answer, so nobody can find out who has an account */
function handle_link() {
  if (!own_post() || !acc()) return;
  $email = strtolower(field('email', 120)); $c = one('SELECT * FROM customers WHERE email=?', [$email]);
  if (!$c && $email === LEAD_TO) { q("INSERT INTO customers(email,business,role,status,created) VALUES(?,'JP Auto Parts','admin','active',?)", [$email, time()]); $c = one('SELECT * FROM customers WHERE email=?', [$email]); }
  if ($c && $c['status'] === 'active' && allowed('link ' . ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 3600) && allowed("link $email", 3, 3600)) mail_link($c, false);
}
function token_customer() { $t = (string) ($_POST['t'] ?? $_GET['t'] ?? ''); return strlen($t) === 48 ? one("SELECT c.*, t.hash FROM tokens t JOIN customers c ON c.id=t.cid WHERE t.hash=? AND t.expires>? AND c.status='active'", [hash('sha256', $t), time()]) : null; }
function handle_password() {
  $c = token_customer(); $p = (string) ($_POST['password'] ?? '');
  if (!$c || !own_post()) return '';
  if (mb_strlen($p) < 10) return 'Use at least 10 characters.';
  if (strlen($p) > 72) return 'Use 72 characters at most.';
  if ($p !== ($_POST['again'] ?? '')) return 'The two passwords are not the same.';
  q('UPDATE customers SET pass=? WHERE id=?', [password_hash($p, PASSWORD_DEFAULT), $c['id']]); q('DELETE FROM tokens WHERE cid=?', [$c['id']]); q('DELETE FROM sessions WHERE cid=?', [$c['id']]);
  if ($c['role'] === 'admin') @unlink(data_dir() . '/admin-login-link.txt');
  start_session($c['id']); go(($c['role'] === 'admin' ? '/admin' : '/account') . '?ok=password');
}

/* orders of logged in customers, always with the prices from our own list */
function order_lines() {
  $in = json_decode((string) ($_POST['items'] ?? ''), true); $out = []; $sum = 0; $open = 0;
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) {
    if (!is_array($x) || !is_string($x['n'] ?? null)) continue;
    $n = trim(preg_replace('/[^\w .\/+&-]/u', '', mb_substr($x['n'], 0, 40))); $b = is_string($x['b'] ?? null) ? mb_substr($x['b'], 0, 20) : ''; $q = max(1, min(999, (int) ($x['q'] ?? 1))); if ($n === '') continue;
    $r = $b !== '' ? rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$b, $n])[0] ?? null : null;
    if ($r) { $out[] = ['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['title'], 'q' => $q, 'l' => (int) $r['price'], 'p' => net($r)]; $sum += $q * net($r); }
    else { $out[] = ['b' => '', 'n' => $n, 'd' => 'Part number we check for you', 'q' => $q, 'l' => null, 'p' => null]; $open++; }
  }
  return [$out, $sum, $open];
}
function lines_text($lines) { return implode("\n", array_map(fn($x) => "$x[q] x " . trim("$x[b] $x[n]") . "\n    $x[d]\n    " . ($x['p'] === null ? 'Price on request' : money($x['p']) . ' each' . ($x['p'] < $x['l'] ? ', list ' . money($x['l']) : '')), $lines)); }
function handle_order() {
  $fail = fn($m, $f = '', $c = 422) => [$c, ['ok' => false, 'error' => $m, 'field' => $f]]; $m = buyer();
  if (!$m || !csrf_ok()) return $fail('You are logged out. Log in again, your list stays here.', '', 403);
  [$lines, $sum, $open] = order_lines(); if (!$lines) return $fail('Add a part to your list first.');
  if (!allowed('order ' . $m['id'], 30, 3600)) return $fail('You placed many orders in a short time. Call us at ' . PHONE . '.', '', 429);
  $v = ['po' => field('po', 40), 'get' => field('get', 60), 'car' => field('car', 140), 'note' => field('note', 2000, true)];
  $ref = 'JPO-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
  q('INSERT INTO orders(ref,cid,at,po,delivery,car,note,total,open,lines) VALUES(?,?,?,?,?,?,?,?,?,?)', [$ref, $m['id'], time(), $v['po'], $v['get'], $v['car'], $v['note'], $sum, $open, json_encode($lines)]);
  $t = "Business: $m[business]\nName: $m[name]\nPhone: $m[phone]\nEmail: $m[email]\n" . ($v['po'] !== '' ? "Your order number: $v[po]\n" : '') . "Delivery: $v[get]\n" . ($v['car'] !== '' ? "Vehicle or VIN: $v[car]\n" : '') . ($v['note'] !== '' ? "\nMessage:\n$v[note]\n" : '') . "\nParts:\n" . lines_text($lines) . "\n\nTotal before tax: " . money($sum) . ($open ? ', without the parts to check' : '') . "\n";
  if (!send_mail(LEAD_TO, "Order $ref, $m[business]", "Order $ref\n\n$t\nOpen it: " . base() . "/admin/order?ref=$ref\n", $m['email'])) error_log("JP order: mail for $ref was not accepted");
  $ok = send_mail($m['email'], "We received your order $ref", "Hello $m[name],\n\nWe received your order $ref. The sales desk checks availability and fit and then confirms it.\n\n$t\nFollow it here: " . base() . "/account/order?ref=$ref\n\nQuestions? Call " . PHONE . ".\n\nJP Auto Parts\n", EMAIL);
  return [200, ['ok' => true, 'ref' => $ref, 'mail' => $ok, 'order' => "/account/order?ref=$ref"]];
}
/* current prices for the list in the browser */
function my_prices() {
  $in = json_decode((string) file_get_contents('php://input', false, null, 0, 40000), true); $o = [];
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) { $r = is_string($x['b'] ?? null) && is_string($x['n'] ?? null) ? rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$x['b'], $x['n']])[0] ?? null : null; $o[] = $r ? net($r) : null; }
  return $o;
}

/* admin */
function handle_admin($path) {
  if (!is_admin() || !csrf_ok()) { http_response_code(403); exit('Log in again.'); }
  if ($path === 'admin/customer') {
    $id = (int) ($_POST['id'] ?? 0); $c = $id ? one("SELECT * FROM customers WHERE id=? AND role='customer'", [$id]) : null; if ($id && !$c) go('/admin/customers');
    $email = strtolower(field('email', 120)); if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Not saved. Check the email address.';
    if (one('SELECT id FROM customers WHERE email=? AND id<>?', [$email, $id])) return 'Not saved. There is already an account with this email address.';
    if (field('business', 80) === '') return 'Not saved. Fill in the business name.';
    $p = []; foreach (CATS as $k => $_) { $x = str_replace(',', '.', trim((string) ($_POST['d'][$k] ?? ''))); if ($x === '') $x = 0; if (!is_numeric($x) || $x < 0 || $x > 100) return 'Not saved. A discount is a number from 0 to 100. Check ' . CATS[$k][0] . '.'; $p[$k] = round((float) $x, 2); }
    $s = in_array($_POST['status'] ?? '', ['new', 'active', 'blocked'], true) ? $_POST['status'] : 'new'; $link = ($_POST['do'] ?? '') === 'link'; if ($link) $s = 'active';
    $v = [$email, field('business', 80), field('name', 80), field('phone', 30), $s, field('note', 1000, true)];
    acc()->beginTransaction();
    if ($c) q('UPDATE customers SET email=?,business=?,name=?,phone=?,status=?,note=? WHERE id=?', [...$v, $id]); else { q('INSERT INTO customers(email,business,name,phone,status,note,created) VALUES(?,?,?,?,?,?,?)', [...$v, time()]); $id = (int) acc()->lastInsertId(); }
    foreach ($p as $k => $x) q('REPLACE INTO discounts VALUES(?,?,?)', [$id, $k, $x]);
    if ($s !== 'active' || ($c && $c['email'] !== $email)) { q('DELETE FROM sessions WHERE cid=?', [$id]); q('DELETE FROM tokens WHERE cid=?', [$id]); }
    acc()->commit();
    go("/admin/customer?id=$id&ok=" . ($link ? (mail_link(one('SELECT * FROM customers WHERE id=?', [$id]), true) ? 'sent' : 'unsent') : 'saved'));
  }
  if ($path === 'admin/view') {
    $c = one("SELECT id FROM customers WHERE id=? AND role='customer'", [(int) ($_POST['id'] ?? 0)]);
    q('UPDATE sessions SET view=? WHERE hash=?', [$c['id'] ?? 0, hash('sha256', $_COOKIE[cookie_name()])]);
    go($c ? '/parts' : (me()['view'] ? '/admin/customer?id=' . (int) me()['view'] : '/admin'));
  }
  if ($path === 'admin/order') {
    $o = one('SELECT o.*, c.email, c.name FROM orders o JOIN customers c ON c.id=o.cid WHERE ref=?', [field('ref', 30)]); $s = field('status', 20); if (!$o || !isset(STATUSES[$s])) go('/admin');
    if ($s !== $o['status']) {
      q('UPDATE orders SET status=? WHERE id=?', [$s, $o['id']]);
      if (!empty($_POST['tell'])) send_mail($o['email'], "Order $o[ref]: " . STATUSES[$s], "Hello $o[name],\n\nYour order $o[ref] now has the status: " . STATUSES[$s] . ".\n\n" . ($s === 'ready' ? (str_starts_with($o['delivery'], 'Pick') ? "You can pick it up at 4471 Chesswood Drive, Toronto.\n\n" : "It is on its way to you soon.\n\n") : '') . 'See your order: ' . base() . "/account/order?ref=$o[ref]\n\nQuestions? Call " . PHONE . ".\n\nJP Auto Parts\n", EMAIL);
    }
    go("/admin/order?ref=$o[ref]&ok=status");
  }
  go('/admin');
}
/* price list upload in pieces, so the upload limit of the server does not matter */
function handle_upload() {
  $no = fn($m) => [422, ['ok' => false, 'error' => $m]]; $dir = data_dir();
  if (!is_admin() || !csrf_ok()) return [403, ['ok' => false, 'error' => 'Log in again.']];
  $at = (int) ($_GET['at'] ?? 0); $total = (int) ($_GET['total'] ?? 0); $f = "$dir/upload.part";
  if ($total < 1 || $total > 60 * 1048576) return $no('Use a file of at most 60 MB.');
  $d = (string) file_get_contents('php://input'); clearstatcache();
  if ($at === 0) @unlink($f); if (($at ? (int) @filesize($f) : 0) !== $at || $at + strlen($d) > $total || $d === '') return $no('The upload was interrupted. Try again.');
  if (file_put_contents($f, $d, FILE_APPEND) !== strlen($d)) return $no('The server could not save the file.');
  if ($at + strlen($d) < $total) return [200, ['ok' => true]];
  return use_price_list($f) ? [200, ['ok' => true, 'done' => true]] : $no('This is not a price list we can read. The current prices stay as they are.');
}
function use_price_list($f) {
  @set_time_limit(300); @ini_set('memory_limit', '256M'); $dir = data_dir(); $b = source_blocks($f);
  if (substr_count($b['parts'] ?? '', "\n") < 100) { @unlink($f); return false; }
  unset($b); $new = "$dir/price-list-" . date('Ymd-His') . '.html'; if (!rename($f, $new)) return false; touch($new); clearstatcache();
  $test = "$dir/parts-new.sqlite"; if (!build_db($new, $test)) { @unlink($new); return false; }
  rename($test, "$dir/" . DB_FILE); touch("$dir/" . DB_FILE, time() + 1);
  $old = glob("$dir/*.html") ?: []; usort($old, fn($x, $y) => filemtime($y) - filemtime($x)); foreach (array_slice($old, 2) as $x) @unlink($x);
  return true;
}
