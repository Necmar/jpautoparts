<?php
if (!defined('JP')) exit;
/* The admin: who may do what, and what happens with the forms. */
const RIGHTS = ['sales' => ['Sales', 'Orders, invoices and customers. Does not see cost prices, profit or margin.'], 'cost' => ['Sales with cost prices', 'The same, and sees cost, profit and margin. Can change the price in an order.'], 'manager' => ['Manager', 'Also changes discounts, price lists, rules and invoice details, and makes credit notes.']];
function staff_tables($db) {
  if ($db->query('PRAGMA user_version')->fetchColumn() >= 6) return;
  $db->exec('BEGIN IMMEDIATE');
  try {
    if ($db->query('PRAGMA user_version')->fetchColumn() < 6) $db->exec("ALTER TABLE customers ADD COLUMN rights TEXT DEFAULT ''; CREATE TABLE events(id INTEGER PRIMARY KEY, oid INT, at INT, who TEXT, what TEXT); CREATE INDEX ev ON events(oid); PRAGMA user_version=6;");
    $db->exec('COMMIT');
  } catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
/* 'cost': sees cost, profit and margin. 'prices': changes prices and settings, makes credit notes. 'owner': manages the logins. */
function can($what) {
  $m = me(); if (!$m) return false; if ($m['role'] === 'admin') return true; if ($m['role'] !== 'staff') return false;
  return match ($what) { 'cost' => in_array($m['rights'], ['cost', 'manager'], true), 'prices' => $m['rights'] === 'manager', default => false };
}
/* which right a page needs. $post: for sending the form on it */
function may($path, $post = false) {
  $n = ['admin/levels' => 'prices', 'admin/prices' => 'prices', 'admin/costs' => 'prices', 'admin/costs.csv' => 'prices', 'admin/delivery' => 'prices', 'admin/upload' => 'prices', 'admin/example' => 'prices', 'admin/team' => 'owner'] + ($post ? ['admin/invoices' => 'prices'] : []);
  if ($post && $path === 'admin/invoice' && in_array($_POST['do'] ?? '', ['credit', 'unpaid'], true)) return can('prices');
  return is_admin() && (!isset($n[$path]) || can($n[$path]));
}
function flash() { return ['saved' => 'Saved.', 'sent' => 'Saved. We sent the login link.', 'unsent' => 'Saved, but the login link could not be mailed.', 'status' => 'Saved.', 'told' => 'Status changed. The customer got an email.', 'untold' => 'Status changed, but the email to the customer could not be sent.', 'invoiced' => 'The invoice is sent to the customer.', 'uninvoiced' => 'The invoice is ready, but the email could not be sent.', 'test' => 'The test is sent to ' . (me()['email'] ?? '') . '.', 'notest' => 'The test could not be sent.', 'paid' => 'Saved. This invoice is paid.', 'unpaid' => 'Saved. This invoice is open again.', 'credit' => 'The credit note is made and sent to the customer.', 'creditonly' => 'The credit note is made. The customer did not get an email.', 'password' => 'Your password is saved.', 'prices' => 'The new price list is live.', 'levels' => 'Saved. Every customer on these levels sees the new prices.', 'costs' => 'The new cost prices are in use.', 'estimates' => 'The estimates are saved.', 'dropped' => 'The cost prices are removed. The website uses the estimates again.', 'removed' => 'The example is removed.', 'placed' => 'The order is placed.', 'placedtold' => 'The order is placed. The customer got an email.', 'changed' => 'The order is changed.', 'changedtold' => 'The order is changed. The customer got an email.'][str('ok')] ?? ''; }

function handle_admin($path) {
  if (!is_admin() || !csrf_ok()) { http_response_code(403); exit('Log in again.'); }
  if (!may($path, true)) { http_response_code(403); exit('Your login does not have the rights for this. Ask the owner.'); }
  if ($path === 'admin/new') { $r = phone_order(); if (is_string($r)) return $r; $GLOBALS['draft'] = $r; return ''; }
  if ($path === 'admin/team') return handle_team();
  if ($path === 'admin/customer') {
    $id = (int) ($_POST['id'] ?? 0); $c = $id ? one("SELECT * FROM customers WHERE id=? AND role='customer'", [$id]) : null; if ($id && !$c) go('/admin/customers');
    $email = strtolower(field('email', 120)); if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Not saved. Check the email address.';
    if (one('SELECT id FROM customers WHERE email=? AND id<>?', [$email, $id])) return 'Not saved. There is already an account with this email address.';
    if (field('business', 80) === '') return 'Not saved. Fill in the business name.';
    if (can('prices')) {
      $p = []; foreach (CATS as $k => $_) { $x = percent($_POST['d'][$k] ?? ''); if ($x === false) return 'Not saved. A discount is a number from 0 to 100. Check ' . CATS[$k][0] . '.'; if ($x !== null) $p[$k] = $x; }
      $level = (int) ($_POST['level'] ?? 0); if (!isset(levels()[$level])) $level = 0;
    }
    $s = in_array($_POST['status'] ?? '', ['new', 'active', 'blocked'], true) ? $_POST['status'] : 'new'; $link = ($_POST['do'] ?? '') === 'link'; if ($link) $s = 'active';
    $v = [$email, field('business', 80), field('name', 80), field('phone', 30), $s, field('note', 1000, true)];
    acc()->beginTransaction();
    if ($c) q('UPDATE customers SET email=?,business=?,name=?,phone=?,status=?,note=? WHERE id=?', [...$v, $id]); else { q('INSERT INTO customers(email,business,name,phone,status,note,created) VALUES(?,?,?,?,?,?,?)', [...$v, time()]); $id = (int) acc()->lastInsertId(); }
    q('UPDATE customers SET address=?,prov=? WHERE id=?', [field('address', 200, true), isset(PROVINCES[field('prov', 2)]) ? field('prov', 2) : 'ON', $id]);
    if (can('prices')) { q('UPDATE customers SET level=? WHERE id=?', [$level, $id]); q('DELETE FROM discounts WHERE cid=?', [$id]); foreach ($p as $k => $x) q('INSERT INTO discounts VALUES(?,?,?)', [$id, $k, $x]); }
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
    $o = order_ref(field('ref', 30)); if (!$o) go('/admin'); if (($_POST['do'] ?? '') === 'lines') return change_order($o);
    $s = field('status', 20); if (!isset(STATUSES[$s])) go('/admin'); $was = $o; $o = price_open_lines($o); if (!is_array($o)) return $o; if ($o['lines'] !== $was['lines'] || $o['fee'] !== $was['fee']) note($o['id'], 'Prices filled in');
    if ($s === 'done' && $o['open']) return 'Not changed. Fill in the price of every part first, then the invoice can be made.';
    if ($s === 'done' && $o['fee'] === null) return 'Not changed. Fill in the delivery costs first, or 0 when delivery is free.';
    $new = $s !== $o['status']; if ($new) q('UPDATE orders SET status=? WHERE id=?', [$s, $o['id']]); $o['status'] = $s; if ($new) note($o['id'], 'Status ' . STATUSES[$was['status']] . ' to ' . STATUSES[$s]); if ($s === 'done') make_invoice($o);
    go("/admin/order?ref=$o[ref]&ok=" . (!$new || empty($_POST['tell']) ? 'status' : (tell_customer($o) ? 'told' : 'untold')));
  }
  $r = handle_pricing($path) ?? handle_delivery($path) ?? handle_invoice($path); if ($r !== null) return $r;
  go('/admin');
}
/* the logins of the people who work here */
function handle_team() {
  $do = field('do', 10); if ($do === 'me') { q('UPDATE customers SET name=? WHERE id=?', [field('name', 80), me()['id']]); go('/admin/team?ok=saved'); }
  $id = (int) ($_POST['id'] ?? 0); $c = $id ? one("SELECT * FROM customers WHERE id=? AND role='staff'", [$id]) : null; if ($id && !$c) go('/admin/team');
  if ($do === 'link' && $c) go('/admin/team?ok=' . ($c['status'] === 'active' && mail_link($c, true) ? 'sent' : 'unsent'));
  $name = field('name', 80); $r = field('rights', 10); if ($name === '') return 'Not saved. Fill in the name.'; if (!isset(RIGHTS[$r])) return 'Not saved. Choose the rights.';
  if ($c) { $s = empty($_POST['blocked']) ? 'active' : 'blocked'; q('UPDATE customers SET name=?,rights=?,status=? WHERE id=?', [$name, $r, $s, $id]); if ($s === 'blocked') { q('DELETE FROM sessions WHERE cid=?', [$id]); q('DELETE FROM tokens WHERE cid=?', [$id]); } go('/admin/team?ok=saved'); }
  $email = strtolower(field('email', 120)); if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Not saved. Check the email address.';
  if (one('SELECT id FROM customers WHERE email=?', [$email])) return 'Not saved. There is already a login with this email address.';
  q("INSERT INTO customers(email,business,name,role,status,rights,created) VALUES(?,'JP Auto Parts',?,'staff','active',?,?)", [$email, $name, $r, time()]);
  go('/admin/team?ok=' . (mail_link(one('SELECT * FROM customers WHERE email=?', [$email]), true) ? 'sent' : 'unsent'));
}
/* price list upload in pieces, so the upload limit of the server does not matter */
function handle_upload() {
  $no = fn($m) => [422, ['ok' => false, 'error' => $m]]; $dir = data_dir();
  if (!can('prices') || !csrf_ok()) return [403, ['ok' => false, 'error' => 'Log in again.']];
  $at = (int) ($_GET['at'] ?? 0); $total = (int) ($_GET['total'] ?? 0); $f = "$dir/upload.part";
  if ($total < 1 || $total > 60 * 1048576) return $no('Use a file of at most 60 MB.');
  $d = (string) file_get_contents('php://input'); clearstatcache();
  if ($at === 0) @unlink($f); if (($at ? (int) @filesize($f) : 0) !== $at || $at + strlen($d) > $total || $d === '') return $no('The upload was interrupted. Try again.');
  if (file_put_contents($f, $d, FILE_APPEND) !== strlen($d)) return $no('The server could not save the file.');
  if ($at + strlen($d) < $total) return [200, ['ok' => true]];
  if (str('kind') === 'costs') { try { $e = use_costs($f); } catch (Throwable $x) { error_log('JP costs: ' . $x->getMessage()); $e = 'The server could not read this file.'; } @unlink($f); return $e === '' ? [200, ['ok' => true, 'done' => true]] : $no($e); }
  return use_price_list($f) ? [200, ['ok' => true, 'done' => true]] : $no('This is not a price list we can read. The current prices stay as they are.');
}
function use_price_list($f) {
  @set_time_limit(300); @ini_set('memory_limit', '256M'); $dir = data_dir(); $b = source_blocks($f);
  if (substr_count($b['parts'] ?? '', "\n") < 100) { @unlink($f); return false; }
  unset($b); $new = "$dir/price-list-" . date('Ymd-His') . '.html'; if (!rename($f, $new)) return false; touch($new); clearstatcache();
  $test = "$dir/parts-new.sqlite"; if (!build_db($new, $test)) { @unlink($new); return false; }
  rename($test, "$dir/" . DB_FILE); touch("$dir/" . DB_FILE, time() + 1);
  $old = glob("$dir/*.html") ?: []; usort($old, fn($x, $y) => filemtime($y) - filemtime($x)); foreach (array_slice($old, 2) as $x) @unlink($x);
  refresh_costs();
  return true;
}
