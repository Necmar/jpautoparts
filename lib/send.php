<?php
if (!defined('JP')) exit;
/* Receives the request forms, mails them to the shop and keeps a copy on the server, outside the website folder. */
const LEAD_TO = 'necip@necmar.nl';
const LEAD_KEEP_DAYS = 180;

function field($k, $max = 200, $lines = false) {
  $v = $_POST[$k] ?? ''; if (!is_string($v)) return '';
  $v = preg_replace($lines ? '/[^\P{C}\n]/u' : '/\p{C}+/u', $lines ? '' : ' ', str_replace("\r\n", "\n", $v)) ?? '';
  return trim(mb_substr($v, 0, $max));
}
function leads() {
  static $db; if ($db) return $db;
  foreach ([data_dir(), sys_get_temp_dir()] as $dir) try {
    if (!is_dir($dir)) @mkdir($dir, 0750);
    if (!is_dir($dir) || !is_writable($dir)) continue;
    $db = new PDO("sqlite:$dir/requests.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $db->exec('CREATE TABLE IF NOT EXISTS requests(id INTEGER PRIMARY KEY, at INT, ref TEXT, kind TEXT, name TEXT, business TEXT, phone TEXT, email TEXT, body TEXT, mailed INT); CREATE TABLE IF NOT EXISTS hits(at INT, who TEXT);');
    @chmod("$dir/requests.sqlite", 0600);
    return $db;
  } catch (Throwable $e) { error_log('JP requests: ' . $e->getMessage()); $db = null; }
  return null;
}
/* false when someone sends too often */
function allowed($who, $max, $seconds) {
  if (!$db = leads()) return true;
  $h = hash('sha256', $who . __DIR__);
  $db->prepare('DELETE FROM hits WHERE at<?')->execute([time() - 86400]);
  $q = $db->prepare('SELECT COUNT(*) FROM hits WHERE who=? AND at>?'); $q->execute([$h, time() - $seconds]);
  if ($q->fetchColumn() >= $max) return false;
  $db->prepare('INSERT INTO hits VALUES(?,?)')->execute([time(), $h]);
  return true;
}
function send_mail($to, $subject, $text, $reply = '', $file = null) {
  $host = preg_replace('/^www\./', '', strtok(host(), ':')); $from = "noreply@$host";
  $h = ['From: JP Auto Parts <' . $from . '>', 'MIME-Version: 1.0', 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . "@$host>"];
  if ($reply) $h[] = "Reply-To: $reply";
  $body = quoted_printable_encode(str_replace("\n", "\r\n", $text)); $plain = "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable";
  if ($file) {
    $b = 'jp' . bin2hex(random_bytes(10)); $h[] = "Content-Type: multipart/mixed; boundary=\"$b\"";
    $body = "--$b\r\n$plain\r\n\r\n$body\r\n--$b\r\nContent-Type: $file[1]; name=\"$file[2]\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$file[2]\"\r\n\r\n" . chunk_split(base64_encode($file[0])) . "--$b--\r\n";
  } else array_push($h, ...explode("\r\n", $plain));
  return @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n"), $body, implode("\r\n", $h), "-f$from");
}
/* [bytes, type, name], null without a photo, a string when it is refused */
function photo() {
  $f = $_FILES['photo'] ?? null;
  if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 6 * 1048576 || !is_uploaded_file($f['tmp_name'])) return 'This photo is too large. Use one under 6 MB, or send the request without it.';
  $d = file_get_contents($f['tmp_name']); $t = @getimagesize($f['tmp_name'])['mime'] ?? (preg_match('/^.{4}ftyp(heic|heix|mif1|msf1)/s', $d) ? 'image/heic' : '');
  $x = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'][$t] ?? null;
  return $x ? [$d, $t, "photo.$x"] : 'Use a photo in JPG, PNG, WebP or HEIC format.';
}
/* the parts on the list, with name and price from our own catalogue */
function request_items() {
  $in = json_decode((string) ($_POST['items'] ?? ''), true); $out = []; $sum = 0; $open = false;
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) {
    if (!is_array($x) || !is_string($x['n'] ?? null)) continue;
    $n = trim(preg_replace('/[^\w .\/+&-]/u', '', mb_substr($x['n'], 0, 40))); $b = is_string($x['b'] ?? null) ? mb_substr($x['b'], 0, 20) : ''; $q = max(1, min(999, (int) ($x['q'] ?? 1)));
    if ($n === '') continue;
    $r = $b !== '' ? rows('SELECT * FROM parts WHERE brand=? AND pn=?', [$b, $n])[0] ?? null : null;
    if ($r) { $out[] = "$q x $r[brand] $r[pn]\n    $r[title]\n    " . money($r['price']) . ' each' . ($r['title'] !== $r['descr'] && !sample() ? "\n    Price list: $r[descr]" : ''); $sum += $q * $r['price']; }
    else { $out[] = "$q x $n\n    Not found in the price list, please check"; $open = true; }
  }
  return [$out, $sum, $open];
}
function handle_request() {
  $fail = fn($msg, $field = '', $code = 422) => [$code, ['ok' => false, 'error' => $msg, 'field' => $field]];
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return $fail('Use the form on the website.', '', 405);
  $o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o !== '' && parse_url($o, PHP_URL_HOST) !== strtok(host(), ':')) return $fail('Use the form on the website.', '', 403);
  if (!$_POST) return $fail('The photo is too large. Use one under 6 MB, or send the request without it.', 'photo', 413);
  if (field('website') !== '') return [200, ['ok' => true, 'ref' => 'JP-000000', 'mail' => false]];
  $kind = ['quick' => 'Price request', 'list' => 'Parts list', 'trade' => 'Trade pricing request'][field('kind')] ?? null; if (!$kind) return $fail('Use the form on the website.');
  $v = ['name' => field('name', 80), 'biz' => field('biz', 80), 'type' => field('type', 40), 'phone' => field('phone', 30), 'email' => field('email', 120), 'car' => field('car', 140), 'get' => field('get', 60), 'part' => field('part', 160), 'note' => field('note', 2000, true)];
  if ($kind === 'Trade pricing request' && $v['email'] === '') return $fail('Fill in your email address. You log in with it later.', 'email');
  [$items, $sum, $open] = request_items();
  if ($kind === 'Trade pricing request' && $v['biz'] === '') return $fail('Fill in your business name.', 'biz');
  if ($kind !== 'Price request' && $v['name'] === '') return $fail('Fill in your name.', 'name');
  if ($kind === 'Price request' && $v['car'] === '' && $v['part'] === '') return $fail('Tell us which vehicle it is for, or give the VIN.', 'car');
  if ($kind === 'Price request' && $v['note'] === '' && $v['part'] === '') return $fail('Tell us which part you need.', 'note');
  if ($kind === 'Parts list' && !$items && $v['note'] === '') return $fail('Add a part to your list, or describe what you need.', 'note');
  if (strlen(preg_replace('/\D/', '', $v['phone'])) < 7) return $fail('Fill in a phone number where we can reach you.', 'phone');
  if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) return $fail('Check your email address.', 'email');
  $photo = photo(); if (is_string($photo)) return $fail($photo, 'photo');
  if (!allowed('ip ' . ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 3600)) return $fail('You sent several requests in a short time. Call us at ' . PHONE . ' and we help you right away.', '', 429);

  if ($items && !$open && $kind === 'Price request') $v['part'] = '';
  $ref = 'JP-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
  $t = "$kind $ref\n\n";
  foreach (['name' => 'Name', 'biz' => 'Business', 'type' => 'Type', 'phone' => 'Phone', 'email' => 'Email', 'car' => 'Vehicle or VIN', 'part' => 'Part', 'get' => 'Delivery'] as $k => $l) if ($v[$k] !== '') $t .= "$l: $v[$k]\n";
  if ($v['note'] !== '') $t .= "\n" . ($kind === 'Trade pricing request' ? 'Buys most' : 'Message') . ":\n$v[note]\n";
  if ($items) $t .= "\nParts:\n" . implode("\n", $items) . "\n\nTotal before tax: " . money($sum) . ($open ? ', without the parts to check' : '') . "\n";
  if ($photo) $t .= "\nPhoto attached.\n";
  if ($kind === 'Trade pricing request' && acc()) {
    $c = one('SELECT * FROM customers WHERE email=?', [$v['email']]);
    if (!$c) { q('INSERT INTO customers(email,business,name,phone,note,created) VALUES(?,?,?,?,?,?)', [strtolower($v['email']), $v['biz'], $v['name'], $v['phone'], trim("$v[type]\n$v[note]"), time()]); $c = ['id' => acc()->lastInsertId(), 'role' => 'customer']; }
    if ($c['role'] === 'customer') $t .= "\nSet discounts and send the login link: " . base() . "/admin/customer?id=$c[id]\n";
  }
  $t .= "\nSent from " . base() . ' on ' . date('Y-m-d H:i') . ' (' . date_default_timezone_get() . ")\n";

  $saved = false;
  if ($db = leads()) try {
    $db->prepare('DELETE FROM requests WHERE at<?')->execute([time() - LEAD_KEEP_DAYS * 86400]);
    $saved = $db->prepare('INSERT INTO requests(at,ref,kind,name,business,phone,email,body,mailed) VALUES(?,?,?,?,?,?,?,?,0)')->execute([time(), $ref, $kind, $v['name'], $v['biz'], $v['phone'], $v['email'], $t]);
  } catch (Throwable $e) { error_log('JP requests: ' . $e->getMessage()); }
  $who = $v['biz'] ?: ($v['name'] ?: $v['phone']);
  $mailed = send_mail(LEAD_TO, "$kind $ref, $who", $t, $v['email'], $photo);
  if ($mailed && $saved) $db->prepare('UPDATE requests SET mailed=1 WHERE ref=?')->execute([$ref]);
  if (!$mailed) { error_log("JP requests: mail for $ref was not accepted"); return $fail('Your request could not be sent. Call us at ' . PHONE . ' or send it by WhatsApp.', '', 500); }

  /* the confirmation holds no text typed by the visitor, so nobody can use it to mail others */
  $conf = $v['email'] !== '' && $db && allowed('mail ' . strtolower($v['email']), 3, 86400)
    && send_mail($v['email'], "We received your request $ref", "Hello,\n\nWe received your request at JP Auto Parts. Your reference is $ref.\n\nThe sales desk checks price, availability and fit, and then contacts you by phone or email. This is not an order yet and nothing is charged.\n\nQuestions? Call " . PHONE . " and mention your reference.\n\nJP Auto Parts\n4471 Chesswood Drive, Toronto, ON M3J 2C3\n" . base() . "\n\nDid you not send this request? Then you can ignore this email.\n", EMAIL);
  return [200, ['ok' => true, 'ref' => $ref, 'mail' => (bool) $conf]];
}

/* pasted part numbers: [{n, q}] in, for each one the matching parts out */
function match_numbers() {
  $in = json_decode((string) file_get_contents('php://input', false, null, 0, 40000), true); $want = [];
  foreach (array_slice(is_array($in) ? $in : [], 0, 200) as $x) if (is_string($x['n'] ?? null)) $want[] = preg_replace('/[^A-Z0-9]/', '', strtoupper(mb_substr($x['n'], 0, 40)));
  $hit = []; $keys = array_values(array_unique(array_filter($want, fn($k) => strlen($k) > 2)));
  if ($keys) foreach (rows("SELECT brand,pn,title,price,cat, UPPER(REPLACE(REPLACE(REPLACE(REPLACE(pn,'-',''),' ',''),'.',''),'/','')) k FROM parts WHERE k IN (" . implode(',', array_fill(0, count($keys), '?')) . ') ORDER BY price', $keys) as $r)
    if (count($hit[$r['k']] ?? []) < 6) $hit[$r['k']][] = ['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['title'], 'p' => net($r)];
  return array_map(fn($k) => $hit[$k] ?? [], $want);
}
