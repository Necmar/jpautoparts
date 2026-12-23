<?php
if (!defined('JP')) exit;

const PHONE = '416-398-5555';
const WHATSAPP = '12896374422';
const EMAIL = 'info@jpparts.ca';

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function str($k) { $v = $_GET[$k] ?? ''; return is_string($v) ? trim(mb_substr($v, 0, 80)) : ''; }
function host() { return preg_match('/^(([a-z0-9-]+\.)*(necmardemo\.nl|jpparts\.ca)|localhost(:\d+)?)$/i', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'jpautoparts.necmardemo.nl'; }
function base() { return (str_starts_with(host(), 'localhost') ? 'http://' : 'https://') . host(); }
function money($c) { return '$' . number_format($c / 100, 2); }
function url($p, $q = []) { $q = array_filter($q, fn($v) => $v !== '' && $v !== null && $v !== 0); return $p . ($q ? '?' . http_build_query($q) : ''); }
function asset($f) { return "/assets/$f?v=" . substr(md5_file(dirname(__DIR__) . "/assets/$f"), 0, 8); }
function part_url($r) { return url('/part', ['brand' => $r['brand'], 'number' => $r['pn']]); }

function img($n) { static $u = []; return $u[$n] ??= asset("img/$n.webp"); }
/* example hours: only shown on the demo site. Fill in the real ones and drop the demo() check. */
function hours() { return demo() ? ['Mon to Fri' => '8:00 to 18:00', 'Saturday' => '9:00 to 14:00', 'Sunday' => 'closed'] : []; }
function pic($r) { return img($r['img'] ?? ($r['cat'] === 'other' ? 'engine-cooling' : $r['cat'])); }
function add_data($r) { return e(json_encode(['b' => $r['brand'], 'n' => $r['pn'], 'd' => $r['title'], 'p' => shown($r)])); }
function wa($t = '') { return 'https://wa.me/' . WHATSAPP . ($t ? '?text=' . rawurlencode($t) : ''); }

function group_links() { $o = []; foreach (DEPTS as $d) foreach ($d[1] as $k) $o[$k] = CATS[$k][0]; return $o; }
function icon($n) {
  $d = ['search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.5 3.5-7 8-7s8 2.5 8 7"/>', 'phone' => '<path d="M5 3h4l2 5-2.5 1.8a12 12 0 0 0 5.700 5.700L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>', 'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>'][$n];
  return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function head($title, $desc, $canonical, $schema = null, $image = 'hero-parts') { ?>
<!DOCTYPE html>
<html lang="en-CA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e(base() . $canonical) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e(base() . $canonical) ?>">
<meta property="og:image" content="<?= e(base() . img($image)) ?>">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/barlow-condensed-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('site.css') ?>">
<script src="<?= asset('site.js') ?>" defer></script>
<?php if ($schema) echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n"; ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php if (demo()) echo '<p class="demo">Preview. ' . (sample() ? 'Products, prices and opening hours' : 'Opening hours') . ' are examples.</p>'; ?>
<?php if ($vc = viewing()) echo '<form class="viewing" method="post" action="/admin/view">' . csrf() . '<span>You see the prices of <b>' . e($vc['business']) . '</b></span><button class="link">Stop</button></form>'; ?>
<?php if (buyer() && !preg_match('~^/account~', $_SERVER['REQUEST_URI'] ?? '')) echo '<form class="viewing mine" method="post" action="/account/prices">' . csrf() . '<input type="hidden" name="back" value="' . e(strtok($_SERVER['REQUEST_URI'] ?? '/', '#')) . '"><span>' . (hidden() ? 'Your own prices are hidden' : 'Prices for <b>' . e(buyer()['business']) . '</b>') . '</span><button class="link">' . (hidden() ? 'Show my prices' : 'Hide my prices') . '</button></form>'; ?>
<?php $at = '/' . explode('/', trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '', '/'))[0]; $on = fn($p) => $at === $p || ($p === '/parts' && $at === '/part') ? ' aria-current="page"' : ''; ?>
<header class="top"><div class="wrap">
<a class="logo" href="/"><img src="/assets/logo.svg" width="219" height="62" alt="JP Auto Parts, home"></a>
<nav id="nav" aria-label="Main">
<details class="mega"><summary<?= $on('/parts') ?>>Parts</summary><div class="panel"><div class="wrap">
<?php foreach (DEPTS as [$name, $list]) { echo '<div><b>' . e($name) . '</b><ul>'; foreach ($list as $k) echo '<li><a href="/parts/' . $k . '">' . e(CATS[$k][0]) . '</a></li>'; echo '</ul></div>'; } ?>
<p><a href="/parts">Search all parts and makes</a></p>
</div></div></details>
<a href="/trade"<?= $on('/trade') ?>>Trade pricing</a><a href="/contact"<?= $on('/contact') ?>>Contact</a><a class="navuser" href="<?= me() ? (is_admin() ? '/admin' : '/account') : '/login' ?>"><?= me() ? (is_admin() ? 'Admin' : 'My account') : 'Business log in' ?></a>
<form class="find" action="/parts" role="search"><label for="hs">Search by part number or name</label><input id="hs" name="q" type="search" value="<?= e(str('q')) ?>" placeholder="Find a part" required><button aria-label="Search"><?= icon('search') ?></button></form>
</nav>
<a class="tel" href="tel:+14163985555"><?= icon('phone') ?><?= PHONE ?></a>
<a class="user" href="<?= me() ? (is_admin() ? '/admin' : '/account') : '/login' ?>"<?= $on('/account') . $on('/admin') . $on('/login') ?>><?= icon('user') ?><?= me() ? (is_admin() ? 'Admin' : 'Account') : 'Log in' ?></a>
<a class="mylist" href="/request"<?= $on('/request') ?>><?= icon('list') ?><span>My list</span> <b data-count>0</b></a>
<button class="menu" aria-expanded="false" aria-controls="nav">Menu</button>
</div></header>
<main id="main">
<?php }

function foot() { ?>
</main>
<footer><div class="wrap">
<div class="who"><img src="/assets/emblem.svg" width="110" height="130" alt="" loading="lazy"><div><h2>JP Auto Parts</h2><p>Wholesale auto parts for garages, body shops, dealers and fleets in Toronto.</p></div></div>
<div class="wide"><h2>Parts</h2><ul class="two"><?php foreach (group_links() as $k => $n) echo '<li><a href="/parts/' . $k . '">' . e($n) . '</a></li>'; ?></ul></div>
<div><h2>Buying from us</h2><ul><li><a href="/parts">Find a part</a></li><li><a href="/trade">Trade pricing</a></li><li><a href="/login">Business log in</a></li><?php if (rules_public()) foreach (RULES as $k => $n) echo "<li><a href=\"/$k\">$n</a></li>"; ?><li><a href="/contact">Contact</a></li></ul></div>
<div><h2>Sales desk</h2><ul><li><a href="tel:+14163985555"><?= PHONE ?></a></li><li><a href="<?= wa() ?>" target="_blank" rel="noopener">WhatsApp <span class="nb">289-637-4422</span></a></li><li><a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a></li><li>Fax 416-398-5556</li></ul></div>
<div><h2>Visit us</h2><address>4471 Chesswood Drive<br>Toronto, ON M3J 2C3</address><p><a href="https://www.google.com/maps/search/?api=1&amp;query=4471+Chesswood+Drive+Toronto+ON+M3J+2C3" target="_blank" rel="noopener">Get directions</a></p>
<?php if (hours()) { echo '<dl>'; foreach (hours() as $d => $t) echo "<div><dt>$d</dt><dd>$t</dd></div>"; echo '</dl>'; } ?></div>
<div class="fine"><p>&copy; <?= date('Y') ?> JP Auto Parts</p><p>Prices are in Canadian dollars, plus tax. Vehicle brand names belong to their owners.</p><p><a href="/privacy">Privacy</a></p></div>
</div></footer>
<div class="dock"><a href="tel:+14163985555">Call</a><a href="<?= wa('Hi JP Auto Parts, I need a price on: ') ?>">WhatsApp</a><a href="/request">My list <b data-count>0</b></a></div>
<dialog id="ask" aria-labelledby="ask-t"><div class="ask-top"><h2 id="ask-t">Ask price and availability</h2><button class="close" aria-label="Close">&times;</button></div><p class="ask-part"></p><?php quick_form('a'); ?></dialog>
<div class="toast" role="status"></div>
</body>
</html>
<?php }

function finder($year = 0, $make = '', $model = '', $cat = '', $engine = '') {
  $years = range(2027, 1984);
  $makes = $year ? makes_for($year) : [];
  $models = $year && $make ? models_for($year, $make) : [];
  if ($model && !in_array($model, $models, true)) array_unshift($models, $model);
  if ($make && !in_array($make, $makes, true)) array_unshift($makes, $make);
  $engines = $year && $model ? engines_for($year, $make, $model) : [];
  $sel = function ($n, $label, $list, $cur, $ph) { ?>
<div><label for="f-<?= $n ?>"><?= $label ?></label><select id="f-<?= $n ?>" name="<?= $n ?>" required<?= $list ? '' : ' disabled' ?>><option value=""><?= $ph ?></option><?php foreach ($list as $v) echo '<option' . ((string) $v === (string) $cur ? ' selected' : '') . '>' . e($v) . '</option>'; ?></select></div>
<?php }; ?>
<form class="finder" action="<?= $cat ? "/parts/$cat" : '/parts' ?>">
<?php $sel('year', 'Year', $years, $year, 'Year'); $sel('make', 'Make', $makes, $make, 'Make'); $sel('model', 'Model', $models, $model, 'Model'); ?>
<div><label for="f-engine">Engine <small>optional</small></label><select id="f-engine" name="engine"<?= $engines ? '' : ' disabled' ?>><option value=""><?= $engines ? 'Any engine' : 'Engine' ?></option><?php foreach ($engines as $g => $l) { echo '<optgroup label="' . $g . '">'; foreach ($l as [$t, $r]) echo '<option value="' . e($t) . '"' . ($t === $engine ? ' selected' : '') . '>' . e("$t, $r") . '</option>'; echo '</optgroup>'; } ?></select></div>
<button class="btn">Show parts</button>
<p class="last" hidden></p>
</form>
<?php }

function vin_form() { ?>
<form class="vin"><label for="vin">Vehicle identification number</label><div><input id="vin" maxlength="17" placeholder="17 characters" autocomplete="off" autocapitalize="characters" spellcheck="false" required><button class="btn plain">Look up</button></div><p class="hint" role="status">It is on your ownership and on the driver’s door jamb.</p></form>
<?php }

/* "Sample" is no brand, on the demo we only show the number */
function part_no($r) { return $r['brand'] === 'Sample' ? $r['pn'] : brand_name($r['brand']) . ' ' . $r['pn']; }
function ask_button($r) { return '<button class="ask" data-ask="' . add_data($r) . '">Ask price and availability</button>'; }
function part_rows($list) { ?>
<ul class="rows">
<?php foreach ($list as $r) { ?>
<li><img src="<?= pic($r) ?>" width="88" height="66" alt="" loading="lazy"><div><a href="<?= e(part_url($r)) ?>"><strong><?= e($r['title']) ?></strong><span><?= e(part_no($r)) ?></span></a><?= ask_button($r) ?></div><?= price_tag($r) ?><button class="btn small" data-add="<?= add_data($r) ?>" aria-label="Add <?= e($r['title'] . ', ' . part_no($r)) ?> to my list">Add</button></li>
<?php } ?>
</ul>
<?php }

function band($title, $text = '', $crumb = '') { ?>
<div class="band"><div class="wrap"><?= $crumb ?><h1><?= e($title) ?></h1><?php if ($text) echo '<p>' . e($text) . '</p>'; ?></div></div>
<?php }

/* one line icon per product group, 48 x 48 */
const GROUP_ICONS = [
  'brakes' => '<path d="M33 10.500A17 17 0 1 0 33 37.5"/><circle cx="22" cy="24" r="6"/><path d="M33 8h5a4 4 0 0 1 4 4v24a4 4 0 0 1-4 4h-5l-3-6c3-6 3-14 0-20z"/>',
  'suspension' => '<path d="M15 6h18M24 6v5M15 42h18M24 42v-5M14 15l20-4M14 21l20-6M14 27l20-6M14 33l20-6M14 37l20-4"/>',
  'steering' => '<circle cx="24" cy="24" r="18"/><circle cx="24" cy="25" r="5"/><path d="M6.5 21C12 19 17 21 19.5 23M41.5 21C36 19 31 21 28.5 23M24 30v12"/>',
  'wheel-bearings' => '<circle cx="24" cy="24" r="18.5"/><circle cx="24" cy="24" r="7.5"/><circle cx="37.0" cy="24.0" r="2.6"/><circle cx="33.2" cy="33.2" r="2.6"/><circle cx="24.0" cy="37.0" r="2.6"/><circle cx="14.8" cy="33.2" r="2.6"/><circle cx="11.0" cy="24.0" r="2.6"/><circle cx="14.8" cy="14.8" r="2.6"/><circle cx="24.0" cy="11.0" r="2.6"/><circle cx="33.2" cy="14.8" r="2.6"/>',
  'engine-cooling' => '<path d="M13 16h20l4 5v4h3v-5h4v16h-4v-4h-3v5H19l-5-5H9V21h4zM18 16v-5M28 16v-5M14 11h18M9 27H4M4 21v12"/>',
  'fuel-system' => '<path d="M9 42V10a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v32M6 42h26M14 12h10v9H14zM29 25h3a3 3 0 0 1 3 3v6a3.5 3.5 0 0 0 7 0V17l-7-7M42 20h-3a3 3 0 0 1-3-3v-5"/>',
  'exhaust' => '<path d="M4 20h7M4 27h7M37 21h7M37 28h7"/><rect x="11" y="14" width="26" height="20" rx="8"/><path d="M19 19v10M24 19v10M29 19v10"/>',
  'filters' => '<ellipse cx="24" cy="11" rx="14" ry="5"/><path d="M10 11v26c0 2.8 6.3 5 14 5s14-2.2 14-5V11M17 20v16M24 21v16M31 20v16"/>',
  'drivetrain' => '<path d="M37.6 20.7L42.8 21.2L42.8 26.8L37.6 27.3L36.0 31.3L39.3 35.3L35.3 39.3L31.3 36.0L27.3 37.6L26.8 42.8L21.2 42.8L20.7 37.6L16.7 36.0L12.7 39.3L8.7 35.3L12.0 31.3L10.4 27.3L5.2 26.8L5.2 21.2L10.4 20.7L12.0 16.7L8.7 12.7L12.7 8.7L16.7 12.0L20.7 10.4L21.2 5.2L26.8 5.2L27.3 10.4L31.3 12.0L35.3 8.7L39.3 12.7L36.0 16.7z"/><circle cx="24" cy="24" r="6"/>',
  'alternators-starters' => '<circle cx="24" cy="24" r="18"/><path d="M26 12l-9 14h7l-2 10 9-14h-7z"/>',
  'sensors-ignition' => '<path d="M21 5h6v6h-6zM20 11h8l1 9H19zM16 20h16v7H16zM19 27h10v10H19zM19 32h10M24 37v3M19 43h9v-4"/>',
  'lighting' => '<path d="M27 9h-4C13 9 8 16 8 24s5 15 15 15h4c3-9 3-21 0-30zM35 13l8-2M36 21h8M36 28h8M35 35l8 2"/>',
  'body-windows' => '<path d="M7 23L21 8h18a2 2 0 0 1 2 2v28a2 2 0 0 1-2 2H11a4 4 0 0 1-4-4zM7 23h34M15 23l9-10h12v10M31 29h5"/>',
  'ac-heating' => '<path d="M24 24V6M19 9l5 5 5-5" transform="rotate(0 24 24)"/><path d="M24 24V6M19 9l5 5 5-5" transform="rotate(60 24 24)"/><path d="M24 24V6M19 9l5 5 5-5" transform="rotate(120 24 24)"/><path d="M24 24V6M19 9l5 5 5-5" transform="rotate(180 24 24)"/><path d="M24 24V6M19 9l5 5 5-5" transform="rotate(240 24 24)"/><path d="M24 24V6M19 9l5 5 5-5" transform="rotate(300 24 24)"/>',
  'other' => '<path d="M24 5l17 9v20l-17 9-17-9V14zM7 14l17 9 17-9M24 23v20M15.5 9.500l17 9"/>',
];
function group_tiles() { ?>
<ul class="tiles">
<?php foreach (group_links() as $k => $n) echo '<li><a href="/parts/' . $k . '"><svg viewBox="0 0 48 48" aria-hidden="true">' . GROUP_ICONS[$k] . '</svg>' . e($n) . '</a></li>'; ?>
</ul>
<?php }

function status_tag($s) { return '<span class="st ' . e($s) . '">' . e(STATUSES[$s] ?? $s) . '</span>'; }
function order_table($lines, $o) { ?>
<table class="tab"><thead><tr><th>Part</th><th class="r">Quantity</th><th class="r">Price</th><th class="r">Total</th></tr></thead><tbody>
<?php foreach ($lines as $x) echo '<tr><td class="lead">' . e($x['d']) . '<small>' . e(trim(($x['b'] === 'Sample' ? '' : $x['b']) . ' ' . $x['n'])) . '</small></td><td class="r" data-l="Quantity">' . (int) $x['q'] . '</td><td class="r" data-l="Price">' . ($x['p'] === null ? 'On request' : money($x['p'])) . '</td><td class="r" data-l="Total">' . ($x['p'] === null ? '' : money($x['p'] * $x['q'])) . '</td></tr>'; ?>
</tbody></table>
<?php foreach (order_totals($o) as $k => $v) echo '<p class="sum' . (str_starts_with($k, 'Total') ? '' : ' part') . '"><span>' . e($k) . '</span><span>' . e($v) . '</span></p>'; ?>
<?php }

/* $id keeps the field ids apart: q on the homepage, a in the dialog */
function quick_form($id) { ?>
<form class="buy quick" data-send action="/send" method="post" enctype="multipart/form-data" novalidate>
<input type="hidden" name="kind" value="quick"><input type="hidden" name="part"><input type="hidden" name="items">
<label for="<?= $id ?>-car">Vehicle or VIN</label><input id="<?= $id ?>-car" name="car" maxlength="140" placeholder="2015 Honda Civic, or 17 characters">
<label for="<?= $id ?>-note"><?= $id === 'a' ? 'Anything else? <small>optional</small>' : 'Which part do you need?' ?></label><input id="<?= $id ?>-note" name="note" maxlength="600" placeholder="<?= $id === 'a' ? 'Quantity, left or right side' : 'Front brake pads, or a part number' ?>">
<label for="<?= $id ?>-phone">Phone</label><input id="<?= $id ?>-phone" name="phone" type="tel" autocomplete="tel" maxlength="30">
<label for="<?= $id ?>-photo">Photo of the old part <small>optional</small></label><input id="<?= $id ?>-photo" name="photo" type="file" accept="image/*">
<?php trap(); ?>
<p class="err" role="alert"></p>
<button class="btn">Send request</button>
<p>We call you back with price and availability. No order yet. <a href="/privacy">Privacy</a></p>
</form>
<?php }
/* people do not see this field, spam robots fill it in */
function trap() { echo '<div class="trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'; }

function lookup() { ?>
<div class="lookup">
<div class="tabs" role="tablist" aria-label="Find a part">
<button role="tab" id="tab-car" aria-controls="p-car" aria-selected="true">Vehicle</button><button role="tab" id="tab-vin" aria-controls="p-vin" aria-selected="false" tabindex="-1">VIN</button><button role="tab" id="tab-num" aria-controls="p-num" aria-selected="false" tabindex="-1">Part number</button>
</div>
<div role="tabpanel" id="p-car" aria-labelledby="tab-car"><?php finder(); ?></div>
<div role="tabpanel" id="p-vin" aria-labelledby="tab-vin" hidden><?php vin_form(); ?></div>
<div role="tabpanel" id="p-num" aria-labelledby="tab-num" hidden><form class="num" action="/parts" role="search"><label for="hq">Part number or name</label><div><input id="hq" name="q" type="search" placeholder="1355076R or alternator" required><button class="btn">Show parts</button></div><p class="hint">More than one number? <a href="/request#paste">Paste your whole list</a></p></form></div>
</div>
<?php }

function cards($list) { ?>
<ul class="cards">
<?php foreach ($list as $r) { ?>
<li><a href="<?= e(part_url($r)) ?>"><img src="<?= pic($r) ?>" width="800" height="600" alt="" loading="lazy"><b><?= e($r['title']) ?></b><span><?= e(part_no($r)) ?></span></a><?= ask_button($r) ?><div><?= price_tag($r) ?><button class="btn plain small" data-add="<?= add_data($r) ?>" aria-label="Add <?= e($r['title']) ?> to my list">Add</button></div></li>
<?php } ?>
</ul>
<?php }
