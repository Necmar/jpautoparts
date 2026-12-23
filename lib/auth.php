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
    pricing_tables($db); invoice_tables($db); delivery_tables($db); staff_tables($db);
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
/* everyone who works at JP Auto Parts. What they may do is in lib/admin.php: can() and may(). */
function is_admin() { return in_array(me()['role'] ?? '', ['admin', 'staff'], true); }
function buyer() { $m = me(); return $m && $m['role'] === 'customer' ? $m : null; }

/* the customer whose prices an admin is looking at */
function viewing() { static $v = false; if ($v === false) $v = is_admin() && me()['view'] ? one("SELECT * FROM customers WHERE id=? AND role='customer'", [me()['view']]) : null; return $v; }

/* posts from our own pages only */
function own_post() {
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return false;
  $o = $_SERVER['HTTP_ORIGIN'] ?? '';
  return $o !== '' ? parse_url($o, PHP_URL_HOST) === strtok(host(), ':') : !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['cross-site', 'same-site'], true);
}
function csrf_ok() { return me() && own_post() && hash_equals(me()['csrf'], (string) ($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '')); }
function csrf() { return '<input type="hidden" name="csrf" value="' . e(me()['csrf'] ?? '') . '">'; }
function go($to) { header('Location: ' . $to, true, 303); exit; }

/* link to choose a password */
function login_link($c, $hours) {
  $t = bin2hex(random_bytes(24)); q('DELETE FROM tokens WHERE cid=? OR expires<?', [$c['id'], time()]);
  q('INSERT INTO tokens VALUES(?,?,?)', [hash('sha256', $t), $c['id'], time() + $hours * 3600]);
  return base() . '/password?t=' . $t;
}
function mail_link($c, $first) {
  $h = $first ? 168 : 2; $l = login_link($c, $h);
  if ($c['role'] === 'admin') @file_put_contents(data_dir() . '/admin-login-link.txt', "$l\nValid for $h hours. Do not share this link.\n");
  $s = $first ? ($c['role'] === 'staff' ? 'Your login for the admin of JP Auto Parts' : 'Your business account at JP Auto Parts') : 'Choose a new password for JP Auto Parts';
  return send_mail($c['email'], $s, letter($first ? ($c['role'] === 'staff' ? 'Your login is ready' : 'Your business account is ready') : 'Choose a new password', [['p', 'Hello' . ($c['name'] ? " $c[name]" : '') . ','],
    ['p', $first ? ($c['role'] === 'staff' ? 'You can log in to the admin of JP Auto Parts to handle orders. Choose your password first.' : 'You see your own prices on the website and you can place orders online. Choose your password first.') : 'You asked for a new password. Choose it with this button.'], ['button', $first ? 'Choose your password' : 'Choose a new password', $l],
    ['p', 'The link works for ' . ($first ? '7 days' : '2 hours') . ' and only once.' . ($first ? '' : ' Did you not ask for this? Then you can ignore this email.')]]), EMAIL);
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
  go($c['role'] !== 'customer' ? '/admin' : (preg_match('~^/(parts|part|request|account)\b[^\\\\]*$~', $n) ? $n : '/account'));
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
  start_session($c['id']); go(($c['role'] !== 'customer' ? '/admin' : '/account') . '?ok=password');
}

/* current prices for the list in the browser */
function my_prices() {
  $in = json_decode((string) file_get_contents('php://input', false, null, 0, 40000), true); $o = [];
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) { $r = is_string($x['b'] ?? null) && is_string($x['n'] ?? null) ? rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$x['b'], $x['n']])[0] ?? null : null; $o[] = $r ? shown($r) : null; }
  return $o;
}
